<?php

namespace App\Jobs;

use App\Models\TradeChunk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Job untuk memproses eksekusi chunk trade secara asynchronous
 * 
 * Job ini akan dijalankan dengan delay sesuai konfigurasi chunking
 * untuk memastikan eksekusi trade dilakukan secara bertahap dan terkontrol
 */
class TradeChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $tradeChunkId;

    /**
     * Konstruktor job dengan ID trade chunk yang akan diproses
     * 
     * @param int $tradeChunkId - ID dari TradeChunk yang akan dieksekusi
     */
    public function __construct($tradeChunkId)
    {
        $this->tradeChunkId = $tradeChunkId;
    }

    /**
     * Eksekusi job untuk memproses trade chunk
     * 
     * Logika:
     * 1. Cari TradeChunk berdasarkan ID
     * 2. Update status is_queued menjadi true (menandakan sudah diproses)
     * 3. Update executed_at dengan timestamp saat ini
     * 
     * Dalam implementasi nyata, di sini bisa ditambahkan:
     * - Komunikasi dengan broker/exchange
     * - Logging untuk audit trail
     * - Error handling untuk kasus gagal eksekusi
     */
    public function handle(): void
    {
        $tradeChunk = TradeChunk::find($this->tradeChunkId);
        
        if ($tradeChunk) {
            // Update status chunk menjadi sudah diproses
            $tradeChunk->update([
                'is_queued' => true,        // Menandakan chunk sudah diproses queue
                'executed_at' => now()      // Timestamp eksekusi aktual
            ]);
        }
    }
}