<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Account;
use App\Models\Symbol;

class ChunkSetting extends Model
{
    use HasFactory;
    // TODO

    protected $fillable = ['account_id', 'symbol_id', 'delay', 'volume'];

    public function account() {
        return $this->belongsTo(Account::class);
    }

    public function symbol() {
        return $this->belongsTo(Symbol::class);
    }
}
