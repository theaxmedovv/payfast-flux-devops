<?php

namespace App\Providers;

use App\Support\ResilientCacheStore;
use Illuminate\Cache\Events\CacheFailedOver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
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
        Cache::extend('resilient', fn ($app, array $config) => Cache::repository(
            new ResilientCacheStore($app['cache'], $app['events'], $config['stores']),
            ['events' => false, ...$config],
        ));

        // Redis o'chganda bitta qisqa ogohlantirish (stack trace yo'q): so'rov fayl keshi bilan davom etadi (D-43).
        Event::listen(CacheFailedOver::class, function (CacheFailedOver $event): void {
            Log::warning('kesh: '.$event->storeName.' javob bermayapti, zaxira keshga o\'tildi', [
                'xato' => class_basename($event->exception),
            ]);
        });

        // Daqiqasiga standart 60 ta so'rov (API_RATE_LIMIT); 429 TOO_MANY_REQUESTS.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            max(1, (int) config('library.rate_limit')),
        )->by((string) $request->ip()));
    }
}
