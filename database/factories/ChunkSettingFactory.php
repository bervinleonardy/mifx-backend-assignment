<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Symbol;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ChunkSetting>
 */
class ChunkSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'symbol_id' => Symbol::factory(),
            'delay' => $this->faker->numberBetween(0, 60),
            'volume' => $this->faker->numberBetween(1, 1000),
        ];
    }
}
