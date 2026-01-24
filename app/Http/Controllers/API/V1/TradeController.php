<?php

namespace App\Http\Controllers\API\V1;

use App\Helpers\Quotes;
use App\Helpers\Rounding;
use App\Http\Controllers\Controller;
use App\Http\Requests\TradeRequest;
use App\Http\Resources\TradeResource;
use App\Jobs\TradeChunkJob;
use App\Models\Account;
use App\Models\ChunkSetting;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\TradeChunk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TradeController extends Controller
{
    /**
     * Menampilkan daftar trade dengan fitur pencarian, sorting, dan pagination
     * 
     * Fitur yang didukung:
     * - Search: Pencarian berdasarkan nama account
     * - Sorting: Pengurutan berdasarkan kolom tertentu (default: id)
     * - Pagination: Pembagian data per halaman (default: 10 item)
     * 
     * @param Request $request - Request dengan parameter query
     * @return JsonResponse - Response JSON dengan data trade
     */
    public function index(Request $request)
    {
        // Query dasar dengan eager loading untuk menghindari N+1 problem
        $query = Trade::with(['account', 'symbolModel']);

        // Fitur pencarian: Cari berdasarkan nama account yang berelasi
        if ($request->filled('search')) {
            $query->whereHas('account', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        // Fitur sorting: Default sort by id ascending
        $sortBy = $request->get('sortBy', 'id');
        $sortDir = $request->get('sortDir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        // Pagination dengan jumlah item per halaman yang dapat dikonfigurasi
        $perPage = $request->get('per_page', 10);
        $trades = $query->paginate($perPage);
        
        // Transform setiap item menggunakan TradeResource untuk konsistensi format
        $trades->getCollection()->transform(function ($trade) {
            return new TradeResource($trade);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => $trades
        ]);
    }

    /**
     * Menampilkan detail trade berdasarkan ID
     * 
     * @param int $id - ID trade yang akan ditampilkan
     * @return JsonResponse - Response JSON dengan data trade atau error 404
     */
    public function show($id)
    {
        // Cari trade dengan eager loading untuk relasi account dan symbol
        $trade = Trade::with(['account', 'symbolModel'])->find($id);
        
        // Return 404 jika trade tidak ditemukan
        if (!$trade) {
            return response()->json([
                'status' => 'error',
                'message' => 'Trade not found'
            ], 404);
        }
        
        // Return data trade menggunakan TradeResource untuk konsistensi format
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new TradeResource($trade)
        ]);
    }

    /**
     * Membuat trade baru dengan logika bisnis yang kompleks
     * 
     * Alur proses:
     * 1. Validasi data account dan symbol
     * 2. Ambil harga pasar real-time dari API
     * 3. Tentukan arah order (BUY/SELL) berdasarkan lot
     * 4. Hitung volume dan validasi balance
     * 5. Terapkan pembulatan sesuai konfigurasi symbol
     * 6. Buat trade record
     * 7. Proses chunking jika volume melebihi batas
     * 8. Dispatch queue jobs untuk setiap chunk
     */
    public function store(TradeRequest $request)
    {
        try {
            // Mulai database transaction untuk memastikan konsistensi data
            DB::beginTransaction();
            
            // Ambil data account dan symbol dari database
            $account = Account::find($request->account_id);
            $symbol = Symbol::where('name', $request->symbol)->first();
            
            // Validasi: Symbol harus terdaftar dalam sistem
            if (!$symbol) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Symbol config not found'
                ], 404);
            }
            
            // Ambil harga pasar real-time dari API Stooq
            $quote = Quotes::example($request->symbol);
            
            // Tentukan arah order berdasarkan nilai lot:
            // - lot > 0 = BUY order (menggunakan harga open)
            // - lot < 0 = SELL order (menggunakan harga close)
            $orderDirection = $request->lot > 0 ? 'BUY' : 'SELL';
            $price = $orderDirection === 'BUY' ? $quote['open'] : $quote['close'];
            
            // Hitung volume trading menggunakan rumus:
            // volume = |lot| * contract_size / price
            // volume_in_currency = volume * price (untuk validasi balance)
            $volume = abs($request->lot) * $symbol->contract_size / $price;
            $volumeInCurrency = $volume * $price;
            
            // Validasi balance: Pastikan account memiliki saldo cukup
            // Menggunakan >= untuk validasi yang lebih ketat
            if ($volumeInCurrency >= $account->balance) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have sufficient balance to place this trade'
                ], 500);
            }
            
            // Cari konfigurasi chunking untuk kombinasi account-symbol ini
            // ChunkSetting menentukan bagaimana trade besar dipecah menjadi bagian kecil
            $chunkSetting = ChunkSetting::where('account_id', $account->id)
                ->where('symbol_id', $symbol->id)
                ->first();
                
            if (!$chunkSetting) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Chunk config not found'
                ], 404);
            }
            
            // Terapkan pembulatan pada volume sesuai strategi yang dikonfigurasi
            // Pembulatan dilakukan untuk menstandarkan ukuran trade
            $roundedVolumeInCurrency = Rounding::round($volumeInCurrency, $symbol->rounding);
            
            // Pembulatan volume untuk keperluan internal (tidak digunakan saat ini)
            $roundedVolume = Rounding::round($volume, $symbol->rounding);
            
            // Buat record trade baru dengan semua data yang sudah dihitung
            $trade = Trade::create([
                'account_id' => $account->id,
                'symbol_id' => $symbol->id,
                'symbol' => $request->symbol,           // String symbol untuk referensi
                'price' => $price,                      // Harga eksekusi
                'lot' => $request->lot,                 // Lot asli (bisa negatif untuk SELL)
                'total_volume' => $roundedVolumeInCurrency, // Volume yang sudah dibulatkan
                'order_direction' => $orderDirection,   // BUY atau SELL
                'rounding' => $symbol->rounding         // Strategi pembulatan yang digunakan
            ]);
            
            // Proses chunking: Jika volume melebihi batas chunk, pecah menjadi beberapa bagian
            // Ini dilakukan untuk mengurangi risiko dan mengatur eksekusi bertahap
            if ($roundedVolumeInCurrency > $chunkSetting->volume) {
                $this->createChunks($trade, $roundedVolumeInCurrency, $chunkSetting);
            }
            
            // Commit transaction jika semua proses berhasil
            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'message' => 'The trade has been successfully placed',
                'data' => new TradeResource($trade->load(['account', 'symbolModel']))
            ]);
            
        } catch (\Exception $e) {
            // Rollback transaction jika terjadi error
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Membuat chunks dari trade yang volume-nya melebihi batas maksimum
     * 
     * Logika chunking:
     * 1. Pecah total volume menjadi bagian-bagian sesuai chunk_volume
     * 2. Buat record TradeChunk untuk setiap bagian
     * 3. Hitung delay kumulatif untuk setiap chunk
     * 4. Dispatch queue job dengan delay yang sesuai
     * 
     * Contoh: Total volume 1000, chunk_volume 300, delay 5 detik
     * - Chunk 1: volume 300, delay 5 detik
     * - Chunk 2: volume 300, delay 10 detik  
     * - Chunk 3: volume 300, delay 15 detik
     * - Chunk 4: volume 100, delay 20 detik
     * 
     * @param Trade $trade - Trade yang akan di-chunk
     * @param int $totalVolume - Total volume yang akan dipecah
     * @param ChunkSetting $chunkSetting - Konfigurasi chunking
     */
    private function createChunks(Trade $trade, int $totalVolume, ChunkSetting $chunkSetting)
    {
        $chunkVolume = $chunkSetting->volume;  // Volume maksimum per chunk
        $remainingVolume = $totalVolume;       // Volume yang belum diproses
        $chunkNumber = 0;                      // Counter untuk nomor chunk
        
        // Loop sampai semua volume terproses
        while ($remainingVolume > 0) {
            // Tentukan volume chunk saat ini (min antara sisa volume dan max chunk)
            $currentChunkVolume = min($remainingVolume, $chunkVolume);
            $chunkNumber++;
            
            // Buat record TradeChunk dengan delay kumulatif
            $tradeChunk = TradeChunk::create([
                'trade_id' => $trade->id,
                'delay' => $chunkSetting->delay * $chunkNumber,  // Delay kumulatif
                'chunk_volume' => $currentChunkVolume,
                'executed_at' => now(),                         // Waktu chunk dibuat
                'is_queued' => false                            // Belum dieksekusi queue
            ]);
            
            // Dispatch queue job dengan delay sesuai urutan chunk
            // Delay kumulatif memastikan eksekusi berurutan dengan jeda waktu
            TradeChunkJob::dispatch($tradeChunk->id)
                ->delay(now()->addSeconds($chunkSetting->delay * $chunkNumber));
            
            // Kurangi volume yang tersisa
            $remainingVolume -= $currentChunkVolume;
        }
    }
}
