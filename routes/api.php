<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

// Test routes only.
Route::prefix('test')->group(function () {
    // Fetch one OnlyFans profile with a signed request.
    Route::get('/{username}', function (string $username) {
        $path = "/api2/v2/users/{$username}";
        $time = (string) now()->getTimestampMs();

        // 1. Hash of: secret text, time, URL, user id (0 = logged out).
        $hash = sha1(implode("\n", ['oSIxoXh1GzAwcIghMnXUtvhOGUf30Qse', $time, $path, 0]));

        // 2. Checksum: add the codes of these 32 characters, minus 556.
        $positions = [26, 0, 11, 21, 17, 27, 15, 24, 6, 2, 26, 4, 13, 10, 25, 28, 36, 34, 9, 26, 3, 5, 21, 26, 9, 21, 7, 18, 39, 5, 8, 24];
        $checksum = -556;
        foreach ($positions as $position) {
            $checksum += ord($hash[$position]);
        }

        // 3. The four parts of the signature.
        $sign = "69750:{$hash}:".dechex(abs($checksum)).':6b22cb2d';

        $response = Http::withHeaders([
            'accept' => 'application/json',
            'app-token' => '33d57ade8c02dbc5a333db99ff9ae26a',
            'x-bc' => '7f8e6850cac052f781c5ef2389ddc68263a82a6f',
            'time' => $time,
            'sign' => $sign,
        ])->get("https://onlyfans.com{$path}");

        return response()->json($response->json(), $response->status());
    });
});
