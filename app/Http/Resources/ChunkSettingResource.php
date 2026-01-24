<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource untuk format response ChunkSetting API
 * Menampilkan data chunk setting dengan relasi account & symbol
 */
class ChunkSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account_id' => $this->account_id,
            'symbol_id' => $this->symbol_id,
            'delay' => $this->delay,
            'volume' => $this->volume,
            // Nested data account untuk kemudahan frontend
            'account' => [
                'id' => $this->account->id,
                'name' => $this->account->name,
            ],
            // Nested data symbol untuk kemudahan frontend
            'symbol' => [
                'id' => $this->symbol->id,
                'name' => $this->symbol->name,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}