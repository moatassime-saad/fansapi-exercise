<?php

use App\Services\OnlyFans\OnlyFansClient;
use Illuminate\Support\Facades\Route;

// Test routes only.
Route::prefix('test')->group(function () {
    // Fetch one OnlyFans profile with a signed request.
    Route::get('/{username}', function (string $username, OnlyFansClient $client) {
        $response = $client->fetchProfile($username);

        return response()->json($response->json(), $response->status());
    });
});
