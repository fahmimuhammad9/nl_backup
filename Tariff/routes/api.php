<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\TariffController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/location', [LocationController::class, 'index']);
Route::post('/location', [LocationController::class, 'store']);

Route::get('/tariff', [TariffController::class, 'index']);
Route::post('/tariff', [TariffController::class, 'store']);
Route::get('/tariff/simulate', [TariffController::class, 'simulate']);
