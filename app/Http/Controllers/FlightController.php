<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightRequest;
use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Http\Request;

class FlightController extends Controller
{
    public function index(Request $request)
    {
        $query = Flight::with('airport');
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
            'airports' => Airport::orderBy('city')->get(),
        ]);
    }

    public function store(FlightRequest $request)
    {
        $flight = Flight::create($request->validated());

        return to_route('flights.index')->with('status', "Рейс {$flight->number} добавлен.");
    }

    public function update(FlightRequest $request, Flight $flight)
    {
        $flight->update($request->validated());

        return to_route('flights.index')->with('status', "Рейс {$flight->number} изменён.");
    }

    public function destroy(Flight $flight)
    {
        $flight->delete();

        return to_route('flights.index')->with('status', "Рейс {$flight->number} удалён.");
    }
}
