<?php

namespace App\Enums;

use Illuminate\Support\Facades\Cache;

/**
 * Which handler reads the upstream's answers.
 */
enum HandlerMode: string
{
    // The handler with the fix. The default.
    case Fixed = 'fixed';

    // The handler behind the incident, kept to reproduce it.
    case Broken = 'broken';

    /**
     * The handler in use now: the one chosen in the dashboard, or else the PROFILE_HANDLER setting.
     */
    public static function current(): self
    {
        return self::from(Cache::get('profile-handler', config('services.onlyfans.handler')));
    }

    /**
     * Use this handler from now on. The choice is kept in the cache,
     * so the queue workers see it without a restart.
     */
    public function activate(): void
    {
        Cache::forever('profile-handler', $this->value);
    }
}
