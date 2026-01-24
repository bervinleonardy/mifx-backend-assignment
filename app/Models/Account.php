<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ChunkSetting;
use App\Models\Trade;

class Account extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'balance'];
    
    public function chunkSettings() {
        return $this->hasMany(ChunkSetting::class);
    }
    
    public function trades() {
        return $this->hasMany(Trade::class);
    }
}
