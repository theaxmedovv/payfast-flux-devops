<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Support\ResilientCacheStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Tests\TestCase;

/**
 * Redis o'chiq bo'lganda ilova yiqilmaydi (D-43): kesh va tezlik cheklovi fayl keshiga o'tadi.
 * Redis manzili ataylab ulanib bo'lmaydigan portga qo'yiladi.
 */
class RedisFailoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'resilient',
            'database.redis.default.host' => '127.0.0.1',
            'database.redis.default.port' => '1',
            'database.redis.cache.host' => '127.0.0.1',
            'database.redis.cache.port' => '1',
        ]);
        Cache::forgetDriver();
        Cache::store('file')->flush();
        ResilientCacheStore::closeCircuit();

        // RateLimiter ilova yuklanganda (test sozlamasi: array kesh) yaratilgan; yangi sozlama bilan qayta quriladi.
        $this->app->forgetInstance(RateLimiter::class);
        Facade::clearResolvedInstance(RateLimiter::class);
        $this->app->getProvider(AppServiceProvider::class)->boot();
    }

    protected function tearDown(): void
    {
        Cache::store('file')->flush();
        ResilientCacheStore::closeCircuit();

        parent::tearDown();
    }

    public function test_api_keeps_working_when_redis_is_down(): void
    {
        $this->api()->getJson('/api/v1/members')->assertOk();
    }

    public function test_rate_limit_falls_back_to_local_cache_when_redis_is_down(): void
    {
        config(['library.rate_limit' => 3]);

        foreach (range(1, 3) as $i) {
            $this->api()->getJson('/api/v1/members')->assertOk();
        }

        $this->api()->getJson('/api/v1/members')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    public function test_health_reports_degraded_cache_but_stays_ready(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.cache', 'degraded');
    }

    public function test_circuit_opens_after_first_failure_and_closes_on_demand(): void
    {
        $this->assertFalse(ResilientCacheStore::circuitOpen());

        $this->api()->getJson('/api/v1/members')->assertOk();

        $this->assertTrue(ResilientCacheStore::circuitOpen());

        ResilientCacheStore::closeCircuit();
        $this->assertFalse(ResilientCacheStore::circuitOpen());
    }

    public function test_circuit_expires_after_configured_seconds(): void
    {
        config(['cache.circuit_seconds' => 5]);
        ResilientCacheStore::openCircuit();
        touch(ResilientCacheStore::circuitFile(), time() - 6);

        $this->assertFalse(ResilientCacheStore::circuitOpen());
    }

    public function test_health_reports_local_cache_when_redis_is_not_used(): void
    {
        config(['cache.default' => 'array']);
        Cache::forgetDriver();

        $this->getJson('/health')->assertOk()->assertJsonPath('checks.cache', 'local');
    }
}
