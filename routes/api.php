<?php

use App\Enums\FakeScenario;
use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use App\Services\OnlyFans\FakeOnlyFans;
use App\Services\OnlyFans\OnlyFansClient;
use Illuminate\Http\Request;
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

// A fake OnlyFans, used instead of the real site by the tests and the workload.
Route::prefix('fake-onlyfans')->group(function () {
    // Choose what the fake answers for one username, for some seconds or until changed.
    Route::get('/scenario/{username}/{scenario}', function (string $username, FakeScenario $scenario, Request $request, FakeOnlyFans $fake) {
        $seconds = $request->integer('seconds') ?: null;

        $fake->setScenario($username, $scenario, $seconds);

        return ['username' => $username, 'scenario' => $scenario, 'seconds' => $seconds];
    });

    // The same address as the real profile API.
    Route::get('/api2/v2/users/{username}', function (string $username, FakeOnlyFans $fake) {
        return $fake->respond($username);
    });
});
