<?php

use App\Services\OnlyFans\FakeOnlyFans;
use App\Services\OnlyFans\OnlyFansClient;
use Illuminate\Support\Facades\Route;

// Test routes only.
Route::prefix('test')->group(function () {
    // Fetch one profile with a signed request, and show the answer as it came.
    Route::get('/{username}', function (string $username, OnlyFansClient $client) {
        $response = $client->fetchProfile($username);

        return response($response->body(), $response->status())
            ->header('Content-Type', 'application/json');
    });
});

// A fake OnlyFans, used instead of the real site by the tests and the workload.
Route::prefix('fake-onlyfans')->group(function () {
    // The same address as the real profile API.
    Route::get('/api2/v2/users/{username}', function (string $username, FakeOnlyFans $fake) {
        return $fake->respond($username);
    });
});
