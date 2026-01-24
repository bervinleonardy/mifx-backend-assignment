<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Trade;

/**
 * Model TradeChunk - Bagian dari trade yang dipecah
 * Menyimpan informasi chunk: volume, delay, status eksekusi
 */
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
    
    // Relasi ke trade parent (many chunks -> 1 trade)
    public function trade() {
        return $this->belongsTo(Trade::class);
    }
}
