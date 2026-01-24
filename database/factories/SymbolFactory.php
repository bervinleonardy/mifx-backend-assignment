<?php

namespace Database\Factories;

use App\Models\Symbol;
use App\Helpers\Rounding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Symbol>
 */
class SymbolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $symbols = ['EURUSD', 'OIL', 'NASDAQ', 'XAUUSD', 'GBPUSD'];
        $contractSizeMap = [
            Rounding::ROUNDING_THOUSANDS => 100000,
            Rounding::ROUNDING_HUNDREDS => 100,
            Rounding::ROUNDING_TWENTY => 20,
            Rounding::ROUNDING_TENS => 10,
            Rounding::ROUNDING_UNIT => 1,
        ];
        $roundingOrder = [
            'GBPUSD' => Rounding::ROUNDING_THOUSANDS,
            'EURUSD' => Rounding::ROUNDING_THOUSANDS,
            'OIL' => Rounding::ROUNDING_HUNDREDS,
            'NASDAQ' => Rounding::ROUNDING_TWENTY,
        ];
        $symbol = $this->faker->randomElement($symbols);
        $rounding = $roundingOrder[$symbol] ?? Rounding::ROUNDING_UNIT;
        $contractSize = $contractSizeMap[$rounding];

        return [
            'name' => $symbol,
            'rounding' => $rounding,
            'contract_size' => $contractSize,
        ];
    }
}

