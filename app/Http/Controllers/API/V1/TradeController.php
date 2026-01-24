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
    public function index(Request $request)
    {
        $query = Trade::with(['account', 'symbolModel']);

        if ($request->filled('search')) {
            $query->whereHas('account', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        $sortBy = $request->get('sortBy', 'id');
        $sortDir = $request->get('sortDir', 'asc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = $request->get('per_page', 10);
        $trades = $query->paginate($perPage);
        
        // Transform the paginated data to use TradeResource
        $trades->getCollection()->transform(function ($trade) {
            return new TradeResource($trade);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => $trades
        ]);
    }

    public function show($id)
    {
        $trade = Trade::with(['account', 'symbolModel'])->find($id);
        
        if (!$trade) {
            return response()->json([
                'status' => 'error',
                'message' => 'Trade not found'
            ], 404);
        }
        
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully',
            'data' => new TradeResource($trade)
        ]);
    }

    public function store(TradeRequest $request)
    {
        try {
            DB::beginTransaction();
            
            $account = Account::find($request->account_id);
            $symbol = Symbol::where('name', $request->symbol)->first();
            
            if (!$symbol) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Symbol config not found'
                ], 404);
            }
            
            // Get market price
            $quote = Quotes::example($request->symbol);
            
            // Determine order direction and price
            $orderDirection = $request->lot > 0 ? 'BUY' : 'SELL';
            $price = $orderDirection === 'BUY' ? $quote['open'] : $quote['close'];
            
            // Calculate volume
            $volume = abs($request->lot) * $symbol->contract_size / $price;
            $volumeInCurrency = $volume * $price;
            
            // Check balance - use >= to be more strict
            if ($volumeInCurrency >= $account->balance) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have sufficient balance to place this trade'
                ], 500);
            }
            
            // Check chunk config after balance check
            $chunkSetting = ChunkSetting::where('account_id', $account->id)
                ->where('symbol_id', $symbol->id)
                ->first();
                
            if (!$chunkSetting) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Chunk config not found'
                ], 404);
            }
            
            // Apply rounding to volume in currency
            $roundedVolumeInCurrency = Rounding::round($volumeInCurrency, $symbol->rounding);
            
            // Apply rounding
            $roundedVolume = Rounding::round($volume, $symbol->rounding);
            
            // Create trade
            $trade = Trade::create([
                'account_id' => $account->id,
                'symbol_id' => $symbol->id,
                'symbol' => $request->symbol,
                'price' => $price,
                'lot' => $request->lot,
                'total_volume' => $roundedVolumeInCurrency,
                'order_direction' => $orderDirection,
                'rounding' => $symbol->rounding
            ]);
            
            // Handle chunking
            if ($roundedVolumeInCurrency > $chunkSetting->volume) {
                $this->createChunks($trade, $roundedVolumeInCurrency, $chunkSetting);
            }
            
            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'message' => 'The trade has been successfully placed',
                'data' => new TradeResource($trade->load(['account', 'symbolModel']))
            ]);
            
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    private function createChunks(Trade $trade, int $totalVolume, ChunkSetting $chunkSetting)
    {
        $chunkVolume = $chunkSetting->volume;
        $remainingVolume = $totalVolume;
        $chunkNumber = 0;
        
        while ($remainingVolume > 0) {
            $currentChunkVolume = min($remainingVolume, $chunkVolume);
            $chunkNumber++;
            
            $tradeChunk = TradeChunk::create([
                'trade_id' => $trade->id,
                'delay' => $chunkSetting->delay * $chunkNumber,
                'chunk_volume' => $currentChunkVolume,
                'executed_at' => now(),
                'is_queued' => false
            ]);
            
            // Dispatch job with delay
            TradeChunkJob::dispatch($tradeChunk->id)
                ->delay(now()->addSeconds($chunkSetting->delay * $chunkNumber));
            
            $remainingVolume -= $currentChunkVolume;
        }
    }
}
