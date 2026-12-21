<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_pagination_and_airport_restriction(): void
    {
        $this->seed();
        $this->assertDatabaseCount('flights', 30);
        $airport = Airport::first();
        $this->get('/flights?airport_id='.$airport->id)
            ->assertOk()
            ->assertViewHas('flights', fn ($list) => $list->count() === 5 && $list->total() === 10)
            ->assertSee('airport_id='.$airport->id.'&page=2');
        $flight = Flight::first();
        $this->get('/flights?q='.$flight->number.'&is_international='.(int) !$flight->is_international)
            ->assertSee('Рейсы не найдены');
        $this->get('/airports')->assertSee($airport->city);
        $this->delete('/airports/'.$airport->id)->assertSessionHas('status', 'Сначала перенесите или удалите рейсы этого аэропорта.');
        $this->assertDatabaseCount('airports', 3);
    }

    public function test_crew_can_be_replaced_and_cleared(): void
    {
        $this->seed();
        $flight = Flight::first();
        $data = $flight->only(['airport_id', 'number', 'ticket_price', 'seats']);
        $data['departure_at'] = '2027-01-12T12:00';
        $url = '/flights/'.$flight->id;
        $this->put($url, $data + ['crew' => [1, 2]])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([1, 2], $flight->crewMembers()->get()->modelKeys());
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->assertCount(0, $flight->crewMembers);
    }
}
