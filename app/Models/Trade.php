<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\TradeChunk;

class Trade extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'account_id', 'symbol_id', 'symbol', 'price', 'lot', 
        'total_volume', 'order_direction', 'rounding'
    ];
    
    public function account() {
        return $this->belongsTo(Account::class);
    }
    
    public function symbolModel() {
        return $this->belongsTo(Symbol::class, 'symbol_id');
    }
    
    public function tradeChunks() {
        return $this->hasMany(TradeChunk::class);
    }
}
