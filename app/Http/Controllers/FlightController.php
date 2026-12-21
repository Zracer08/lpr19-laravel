<?php

namespace App\Http\Controllers;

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
}
