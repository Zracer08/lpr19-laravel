<?php

namespace Database\Factories;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Factories\Factory;

class FlightFactory extends Factory
{
    public function definition(): array
    {
        return [
            'airport_id' => Airport::factory(),
            'number' => fake()->randomElement(['KC', 'FS', 'DV']).fake()->unique()->numberBetween(100, 9999),
            'departure_at' => now()->addMinutes(fake()->numberBetween(60, 43200))->startOfMinute(),
            'seats' => fake()->randomElement([108, 150, 180, 220]),
            'ticket_price' => fake()->randomFloat(2, 15000, 230000),
            'is_international' => fake()->boolean(40),
            'description' => fake()->optional()->randomElement(['Багаж до 23 кг', 'Только ручная кладь', 'Питание включено']),
        ];
    }
}
