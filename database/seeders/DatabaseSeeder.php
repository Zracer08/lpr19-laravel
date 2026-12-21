<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\CrewMember;
use App\Models\Flight;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $airports = Airport::factory()->count(3)->create();
        $crew = collect(['Арман Ким', 'Мира Омарова', 'Илья Попов', 'Алия Асанова', 'Дана Ли', 'Павел Орлов'])
            ->map(fn ($name) => CrewMember::create(['name' => $name]));

        foreach ($airports as $airport) {
            $flights = Flight::factory()->for($airport)->count(10)->create();
            foreach ($flights as $flight) {
                $flight->crewMembers()->sync($crew->random(3)->pluck('id'));
            }
        }
    }
}
