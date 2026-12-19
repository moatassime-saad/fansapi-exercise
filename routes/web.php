<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// The test page and the actions of its buttons.
Route::controller(DashboardController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/dashboard/jobs/{id}', 'job');
    Route::get('/dashboard/{username}/scenario', 'scenario');
    Route::post('/dashboard/{username}/scenario/{scenario}', 'setScenario');
    Route::post('/dashboard/{username}/refresh', 'refresh');
    Route::get('/dashboard/{username}/saved', 'saved');
});
