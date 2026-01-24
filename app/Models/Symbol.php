<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ChunkSetting;
use App\Models\Trade;

/**
 * Model Symbol - Representasi instrumen trading
 * Menyimpan konfigurasi symbol: nama, contract size, dan strategi rounding
 */
class Symbol extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'contract_size', 'rounding'];
    
    // Relasi ke chunk settings (1 symbol -> many chunk settings)
    public function chunkSettings() {
        return $this->hasMany(ChunkSetting::class);
    }
    
    // Relasi ke trades (1 symbol -> many trades)
    public function trades() {
        return $this->hasMany(Trade::class);
    }
}
