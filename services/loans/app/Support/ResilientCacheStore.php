<?php

namespace App\Support;

use Illuminate\Cache\Events\CacheFailedOver;
use Illuminate\Cache\FailoverStore;
use Throwable;

/**
 * Redis -> fayl keshi zaxirasi "circuit breaker" bilan (D-43).
 *
 * Laravel'ning FailoverStore'i har kesh amalida Redis'ni qayta urinadi. Tezlik cheklovi bir so'rovda
 * bir necha amal qiladi, shuning uchun Redis o'chiq bo'lsa har so'rov amallar soni x timeout kutardi
 * (Compose'da ~5 s). Bu store Redis xato bergach uni REDIS_CIRCUIT_SECONDS (standart 10 s) davomida
 * chetlab o'tadi: bu vaqtda amallar darhol zaxira keshga ketadi. Holat pod/konteyner ichidagi
 * faylda (php-fpm so'rovlar orasida xotira saqlamaydi).
 */
class ResilientCacheStore extends FailoverStore
{
    public static function circuitFile(): string
    {
        return storage_path('framework/cache/redis-circuit');
    }

    public static function circuitSeconds(): int
    {
        return max(1, (int) config('cache.circuit_seconds', 10));
    }

    public static function circuitOpen(): bool
    {
        $changed = @filemtime(self::circuitFile());

        return $changed !== false && (time() - $changed) < self::circuitSeconds();
    }

    public static function openCircuit(): void
    {
        $file = self::circuitFile();

        if (! is_dir(dirname($file))) {
            @mkdir(dirname($file), 0755, true);
        }

        @touch($file);
    }

    public static function closeCircuit(): void
    {
        @unlink(self::circuitFile());
    }

    protected function attemptOnAllStores(string $method, array $arguments)
    {
        [$lastException, $failedCaches] = [null, []];

        try {
            foreach ($this->stores as $store) {
                if ($store === 'redis' && self::circuitOpen()) {
                    $failedCaches[] = $store;

                    continue;
                }

                try {
                    return $this->store($store)->{$method}(...$arguments);
                } catch (Throwable $e) {
                    $lastException = $e;
                    $failedCaches[] = $store;

                    if ($store === 'redis') {
                        self::openCircuit();
                    }

                    if (! in_array($store, $this->failingCaches)) {
                        $this->events->dispatch(new CacheFailedOver($store, $e));
                    }
                }
            }
        } finally {
            $this->failingCaches = $failedCaches;
        }

        throw $lastException ?? new \RuntimeException('Hamma kesh storelari javob bermadi.');
    }
}
