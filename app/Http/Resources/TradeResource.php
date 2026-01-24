<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource untuk format response Trade API
 * Menampilkan data trade dengan relasi account & symbol
 */
class TradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Nested data account
            'account' => [
                'id' => $this->account->id,
                'name' => $this->account->name,
            ],
            // Nested data symbol model
            'symbol' => [
                'id' => $this->symbolModel->id,
                'name' => $this->symbolModel->name,
            ],
            'trade_symbol' => $this->symbol, // String symbol dari request
            'price' => (float) $this->price,
            'lot' => (float) $this->lot,
            'total_volume' => $this->total_volume,
            'order_direction' => $this->order_direction,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}