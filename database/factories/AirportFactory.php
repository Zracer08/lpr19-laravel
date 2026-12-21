<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AirportFactory extends Factory
{
    public function definition(): array
    {
        $cities = ['ALA' => 'Алматы', 'NQZ' => 'Астана', 'CIT' => 'Шымкент',
            'SCO' => 'Актау', 'GUW' => 'Атырау', 'KGF' => 'Караганда'];
        $code = fake()->unique()->randomElement(array_keys($cities));

        return ['code' => $code, 'city' => $cities[$code]];
    }
}
