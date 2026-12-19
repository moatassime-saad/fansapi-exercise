<?php

namespace App\Services\OnlyFans;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class OnlyFansClient
{
    /**
     * Fetch a public profile, as a logged-out visitor.
     */
    public function fetchProfile(string $username): Response
    {
        $path = "/api2/v2/users/{$username}";
        $time = (string) now()->getTimestampMs();

        return Http::timeout(config('services.onlyfans.timeout'))->withHeaders([
            'accept' => 'application/json',
            'app-token' => config('services.onlyfans.app_token'),
            'x-bc' => bin2hex(random_bytes(20)),
            'time' => $time,
            'sign' => $this->sign($path, $time),
        ])->get(config('services.onlyfans.base_url').$path);
    }

    /**
     * Build the signature OnlyFans expects for this URL and time.
     */
    private function sign(string $path, string $time): string
    {
        $rules = config('services.onlyfans.sign');

        // 1. Hash of: secret text, time, URL, user id (0 = logged out).
        $hash = sha1(implode("\n", [$rules['secret'], $time, $path, 0]));

        // 2. Checksum: add the codes of the chosen characters, plus the offset.
        $checksum = $rules['offset'];
        foreach ($rules['positions'] as $position) {
            $checksum += ord($hash[$position]);
        }

        // 3. The four parts of the signature.
        return implode(':', [$rules['prefix'], $hash, dechex(abs($checksum)), $rules['suffix']]);
    }
}
