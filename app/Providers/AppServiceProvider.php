<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Daqiqasiga standart 60 ta so'rov (API_RATE_LIMIT); 429 TOO_MANY_REQUESTS.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            max(1, (int) config('library.rate_limit')),
        )->by((string) $request->ip()));
    }
}
