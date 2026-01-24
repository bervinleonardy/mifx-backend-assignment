<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Trade;

class TradeChunk extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'trade_id', 'delay', 'chunk_volume', 'executed_at', 'is_queued'
    ];
    
    protected $casts = [
        'executed_at' => 'datetime',
        'is_queued' => 'boolean'
    ];
    
    public function trade() {
        return $this->belongsTo(Trade::class);
    }
}
