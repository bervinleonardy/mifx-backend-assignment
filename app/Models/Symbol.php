<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ChunkSetting;
use App\Models\Trade;

class Symbol extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'contract_size', 'rounding'];
    
    public function chunkSettings() {
        return $this->hasMany(ChunkSetting::class);
    }
    
    public function trades() {
        return $this->hasMany(Trade::class);
    }
}
