<?php

namespace App\Services\OnlyFans;

use App\Enums\FakeScenario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * A fake OnlyFans, for the tests and the workload. It never calls the real site.
 */
class FakeOnlyFans
{
    /**
     * Choose what the fake answers for one username.
     * With seconds, it goes back to the old format after that time.
     */
    public function setScenario(string $username, FakeScenario $scenario, ?int $seconds = null): void
    {
        Cache::put($this->key($username), $scenario->value, $seconds);
    }

    /**
     * The scenario in use for one username. The old format when nothing was chosen.
     */
    public function scenario(string $username): FakeScenario
    {
        return FakeScenario::from(Cache::get($this->key($username), FakeScenario::OldFormat->value));
    }

    /**
     * Answer the way the upstream would for this username.
     */
    public function respond(string $username): JsonResponse|Response
    {
        $scenario = $this->scenario($username);

        return match ($scenario) {
            FakeScenario::OldFormat, FakeScenario::NewFormat => response()->json($this->fixture($scenario)),
            FakeScenario::RateLimited => response()->json(['error' => ['code' => 429, 'message' => 'Too many requests']], 429),
            FakeScenario::ServerError => response('', 500),
        };
    }

    /**
     * Read a saved response from tests/Fixtures/onlyfans.
     */
    private function fixture(FakeScenario $scenario): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/onlyfans/{$scenario->value}.json")), true);
    }

    private function key(string $username): string
    {
        return "fake-onlyfans:{$username}";
    }
}
