<?php

namespace Database\Factories;

use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Visit> */
class VisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ip' => $this->faker->ipv4(),
            'city' => $this->faker->randomElement(['Moscow', 'Saint Petersburg', 'Berlin', 'Amsterdam', 'New York']),
            'country' => $this->faker->randomElement(['Russia', 'Germany', 'Netherlands', 'United States']),
            'device' => $this->faker->randomElement(['desktop', 'mobile', 'tablet']),
            'browser' => $this->faker->randomElement(['Chrome', 'Firefox', 'Safari']),
            'os' => $this->faker->randomElement(['macOS', 'Windows', 'iOS', 'Android']),
            'page_url' => $this->faker->url(),
            'referrer' => $this->faker->optional()->url(),
            'language' => 'en-US',
            'screen' => '1920x1080',
            'visited_at' => $this->faker->dateTimeBetween('-7 days'),
        ];
    }
}
