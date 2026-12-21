<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightRequest;
use App\Models\Airport;
use App\Models\CrewMember;
use Illuminate\Support\Facades\DB;
use App\Models\Flight;
use Illuminate\Http\Request;

class FlightController extends Controller
{
    public function index(Request $request)
    {
        $query = Flight::with(['airport', 'crewMembers']);
        if ($request->filled('q')) {
            $query->where('number', 'like', '%'.$request->string('q')->trim().'%');
        }
        foreach (['airport_id', 'is_international'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->integer($field));
            }
        }

        return view('flights.index', [
            'flights' => $query->latest()->orderByDesc('id')->paginate(5)->withQueryString(),
            'airports' => Airport::orderBy('city')->get(),
        ]);
    }

    public function create()
    {
        return $this->form(new Flight());
    }

    public function edit(Flight $flight)
    {
        return $this->form($flight);
    }

    private function form(Flight $flight)
    {
        return view('flights.form', [
            'flight' => $flight,
            'members' => CrewMember::orderBy('name')->get(),
            'airports' => Airport::orderBy('city')->get(),
        ]);
    }

    private function saveFlight(FlightRequest $request, Flight $flight): Flight
    {
        return DB::transaction(function () use ($request, $flight) {
            $flight->fill($request->safe()->except('crew'));
            $flight->save();
            $flight->crewMembers()->sync($request->validated('crew', []));

            return $flight;
        });
    }

    public function store(FlightRequest $request)
    {
        $flight = $this->saveFlight($request, new Flight());

        return to_route('flights.index')->with('status', "Рейс {$flight->number} добавлен.");
    }

    public function update(FlightRequest $request, Flight $flight)
    {
        $this->saveFlight($request, $flight);

        return to_route('flights.index')->with('status', "Рейс {$flight->number} изменён.");
    }

    public function destroy(Flight $flight)
    {
        $flight->delete();

        return to_route('flights.index')->with('status', "Рейс {$flight->number} удалён.");
    }
}
