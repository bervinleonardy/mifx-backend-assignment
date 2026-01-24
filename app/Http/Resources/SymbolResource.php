<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource untuk format response Symbol API
 * Standardisasi output JSON untuk data symbol trading
 */
class SymbolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'contract_size' => $this->contract_size,
            'rounding' => $this->rounding,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}