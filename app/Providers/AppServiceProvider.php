<?php

namespace App\Providers;

use App\Enums\HandlerMode;
use App\Services\OnlyFans\BrokenProfileHandler;
use App\Services\OnlyFans\FixedProfileHandler;
use App\Services\OnlyFans\ProfileHandler;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // When a job asks for a ProfileHandler, the PROFILE_HANDLER setting decides which one it gets.
        $this->app->bind(ProfileHandler::class, fn () => match (HandlerMode::from(config('services.onlyfans.handler'))) {
            HandlerMode::Fixed => new FixedProfileHandler,
            HandlerMode::Broken => new BrokenProfileHandler,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
