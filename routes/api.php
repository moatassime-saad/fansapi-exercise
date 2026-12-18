<?php

use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use App\Services\OnlyFans\OnlyFansClient;
use Illuminate\Support\Facades\Route;

// Test routes only.
Route::prefix('test')->group(function () {
    // Fetch one OnlyFans profile with a signed request.
    Route::get('/{username}', function (string $username, OnlyFansClient $client) {
        $response = $client->fetchProfile($username);

        return response()->json($response->json(), $response->status());
    });

    // Queue a background refresh for one profile.
    Route::get('/{username}/refresh', function (string $username) {
        $account = Account::firstOrCreate(['name' => 'Test']);
        $profile = Profile::firstOrCreate(['username' => $username], ['account_id' => $account->id]);

        RefreshProfileJob::dispatch($profile->id);

        return ['queued' => true, 'profile_id' => $profile->id];
    });

    // Show what is saved for one profile.
    Route::get('/{username}/saved', function (string $username) {
        return Profile::where('username', $username)->firstOrFail();
    });
});
