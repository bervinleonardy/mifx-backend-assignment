<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Account;
use App\Models\Symbol;

/**
 * Model ChunkSetting - Konfigurasi pembagian volume trade
 * Mengatur delay dan volume maksimum per chunk untuk setiap pasangan account-symbol
 */
class ChunkSetting extends Model
{
    use HasFactory;

    protected $fillable = ['account_id', 'symbol_id', 'delay', 'volume'];

    // Relasi ke account (many chunk settings -> 1 account)
    public function account() {
        return $this->belongsTo(Account::class);
    }

    // Relasi ke symbol (many chunk settings -> 1 symbol)
    public function symbol() {
        return $this->belongsTo(Symbol::class);
    }
}
