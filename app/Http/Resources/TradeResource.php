<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account' => [
                'id' => $this->account->id,
                'name' => $this->account->name,
            ],
            'symbol' => [
                'id' => $this->symbolModel->id,
                'name' => $this->symbolModel->name,
            ],
            'trade_symbol' => $this->symbol, // This is the string attribute
            'price' => (float) $this->price,
            'lot' => (float) $this->lot,
            'total_volume' => $this->total_volume,
            'order_direction' => $this->order_direction,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}