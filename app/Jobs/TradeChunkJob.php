<?php

namespace App\Jobs;

use App\Models\TradeChunk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TradeChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $tradeChunkId;

    public function __construct($tradeChunkId)
    {
        $this->tradeChunkId = $tradeChunkId;
    }

    public function handle(): void
    {
        $tradeChunk = TradeChunk::find($this->tradeChunkId);
        
        if ($tradeChunk) {
            $tradeChunk->update([
                'is_queued' => true,
                'executed_at' => now()
            ]);
        }
    }
}