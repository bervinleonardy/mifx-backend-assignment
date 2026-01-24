<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use Illuminate\Database\Eloquent\Factories\Factory;

class TradeFactory extends Factory
{
    protected $model = Trade::class;

    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'symbol_id' => Symbol::factory(),
            'symbol' => 'CL.F',
            'price' => $this->faker->randomFloat(2, 50, 100),
            'lot' => 1,
            'total_volume' => $this->faker->randomFloat(2, 1, 10),
            'order_direction' => 'BUY',
            'rounding' => 'thousands',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
