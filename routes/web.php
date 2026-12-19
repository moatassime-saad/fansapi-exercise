<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// The test page and the actions of its buttons.
Route::controller(DashboardController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/dashboard/jobs/{id}', 'job');
    Route::post('/dashboard/handler/{handler}', 'handler');
    Route::post('/dashboard/workload', 'runWorkload');
    Route::get('/dashboard/workload', 'workload');
    Route::post('/dashboard/scheduler', 'runScheduler');
    Route::get('/dashboard/search', 'search');
    Route::get('/dashboard/log', 'log');
    Route::post('/dashboard/{username}/due', 'makeDue');
    Route::post('/dashboard/{username}/replay', 'replay');
    Route::post('/dashboard/{username}/reset', 'reset');
    Route::get('/dashboard/{username}/scenario', 'scenario');
    Route::post('/dashboard/{username}/scenario/{scenario}', 'setScenario');
    Route::post('/dashboard/{username}/refresh', 'refresh');
    Route::get('/dashboard/{username}/saved', 'saved');
});
