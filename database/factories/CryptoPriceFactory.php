<?php

namespace Database\Factories;

use App\Models\CryptoPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CryptoPrice> */
class CryptoPriceFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->randomElement(['Bitcoin', 'Ethereum', 'Solana', 'Cardano', 'Polkadot']);

        return [
            'coin_id' => strtolower($name),
            'symbol' => strtolower(substr($name, 0, 3)),
            'name' => $name,
            'current_price' => $this->faker->randomFloat(2, 0.01, 100000),
            'market_cap' => $this->faker->randomFloat(2, 1_000_000, 2_000_000_000_000),
            'total_volume' => $this->faker->randomFloat(2, 100_000, 50_000_000_000),
            'price_change_percentage_24h' => $this->faker->randomFloat(4, -25, 25),
            'recorded_at' => now(),
        ];
    }
}
