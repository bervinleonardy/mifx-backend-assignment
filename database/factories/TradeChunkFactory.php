<?php

namespace Database\Factories;

use App\Models\TradeChunk;
use Illuminate\Database\Eloquent\Factories\Factory;

class TradeChunkFactory extends Factory
{
    protected $model = TradeChunk::class;

    public function definition(): array
    {
        return [
            'trade_id' => 1,
            'delay' => 5,
            'chunk_volume' => $this->faker->randomFloat(2, 0.1, 1),
            'executed_at' => now()->addSeconds(5),
            'is_queued' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
