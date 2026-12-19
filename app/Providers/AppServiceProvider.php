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
        // When a job asks for a ProfileHandler, it gets the one in use now: fixed or broken.
        $this->app->bind(ProfileHandler::class, fn () => match (HandlerMode::current()) {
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
