<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_flight_crud(): void
    {
        $this->get('/')->assertRedirect('/flights');
        $data = [
            'airport_id' => Airport::factory()->create()->id, 'number' => 'KC101',
            'departure_at' => '2027-01-12T12:00', 'seats' => 140, 'ticket_price' => '17500.50',
            'is_international' => 1,
        ];
        $this->get('/flights/create')->assertOk();
        $this->post('/flights', $data)->assertSessionHasNoErrors();
        $flight = Flight::sole();
        $this->post('/flights', $data)->assertSessionHasErrors('number');
        $this->get("/flights/$flight->id/edit")->assertSee('KC101');
        unset($data['is_international']);
        $data['seats'] = 105;
        $this->put("/flights/$flight->id", $data)->assertSessionHasNoErrors();
        $this->assertFalse($flight->refresh()->is_international);
        $this->assertEquals(105, $flight->seats);
        $this->delete("/flights/$flight->id")->assertRedirect('/flights');
        $this->assertDatabaseCount('flights', 0);
    }

    public function test_invalid_input(): void
    {
        $this->post('/flights', [
            'number' => 'K', 'airport_id' => 999999, 'seats' => 0, 'ticket_price' => -1,
        ])->assertSessionHasErrors(['number', 'airport_id', 'seats', 'ticket_price', 'departure_at']);
        $this->assertDatabaseCount('flights', 0);
    }
}
