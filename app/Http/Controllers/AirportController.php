<?php

namespace App\Http\Controllers;

use App\Models\Airport;
use Illuminate\Database\QueryException;

class AirportController extends Controller
{
    public function index()
    {
        return view('airports.index', [
            'airports' => Airport::withCount('flights')->orderBy('city')->get(),
        ]);
    }

    public function destroy(Airport $airport)
    {
        try {
            $airport->delete();
        } catch (QueryException $e) {
            if (!in_array($e->errorInfo[1] ?? null, [1451, 19], true)) {
                throw $e;
            }

            return back()->with('status', 'Сначала перенесите или удалите рейсы этого аэропорта.');
        }

        return to_route('airports.index')->with('status', "Аэропорт {$airport->code} удалён.");
    }
}
