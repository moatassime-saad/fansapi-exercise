<?php

namespace App\Services\OnlyFans;

use App\Enums\FakeScenario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;

/**
 * A fake OnlyFans, for the tests and the workload. It never calls the real site.
 */
class FakeOnlyFans
{
    // How long the fake takes to answer.
    public const LATENCY_MS = 300;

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
     * Rate limit one username for some seconds, whatever its scenario.
     * When the time is over, its scenario answers again.
     */
    public function rateLimit(string $username, int $seconds): void
    {
        Cache::put("fake-onlyfans-limit:{$username}", true, $seconds);
    }

    /**
     * Answer the way the upstream would for this username.
     */
    public function respond(string $username): JsonResponse|Response
    {
        // A real site takes time to answer.
        Sleep::for(self::LATENCY_MS)->milliseconds();

        if (Cache::has("fake-onlyfans-limit:{$username}")) {
            return $this->tooManyRequests();
        }

        $scenario = $this->scenario($username);

        return match ($scenario) {
            FakeScenario::OldFormat, FakeScenario::NewFormat, FakeScenario::RealFormat => response()->json($this->fixture($scenario)),
            FakeScenario::RateLimited => $this->tooManyRequests(),
            FakeScenario::ServerError => response('', 500),
            FakeScenario::Timeout => $this->tooLate(),
            FakeScenario::NotFound => response()->json(['error' => ['code' => 0, 'message' => 'User not found']], 404),
        };
    }

    /**
     * Answer two seconds after the client stopped waiting.
     */
    private function tooLate(): Response
    {
        Sleep::for(config('services.onlyfans.timeout') + 2)->seconds();

        return response('', 504);
    }

    /**
     * A 429 with no Retry-After header, as in the brief.
     */
    private function tooManyRequests(): JsonResponse
    {
        return response()->json(['error' => ['code' => 429, 'message' => 'Too many requests']], 429);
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
