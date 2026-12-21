<?php

use App\Http\Controllers\AirportController;
use App\Http\Controllers\FlightController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/flights');
Route::resource('flights', FlightController::class)->except('show');
Route::resource('airports', AirportController::class)->only(['index', 'destroy']);
