<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\TradeChunk;

/**
 * Model Trade - Representasi transaksi trading
 * Menyimpan data trade: account, symbol, price, lot, volume, dan arah order
 */
class Trade extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'account_id', 'symbol_id', 'symbol', 'price', 'lot', 
        'total_volume', 'order_direction', 'rounding'
    ];
    
    // Relasi ke account (many trades -> 1 account)
    public function account() {
        return $this->belongsTo(Account::class);
    }
    
    // Relasi ke symbol model (many trades -> 1 symbol)
    public function symbolModel() {
        return $this->belongsTo(Symbol::class, 'symbol_id');
    }
    
    // Relasi ke trade chunks (1 trade -> many chunks)
    public function tradeChunks() {
        return $this->hasMany(TradeChunk::class);
    }
}
