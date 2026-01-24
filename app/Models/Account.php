<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ChunkSetting;
use App\Models\Trade;

/**
 * Model Account - Representasi akun trading
 * Menyimpan data nama dan balance untuk trading
 */
class Account extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'balance'];
    
    // Relasi ke chunk settings (1 account -> many chunk settings)
    public function chunkSettings() {
        return $this->hasMany(ChunkSetting::class);
    }
    
    // Relasi ke trades (1 account -> many trades)
    public function trades() {
        return $this->hasMany(Trade::class);
    }
}
