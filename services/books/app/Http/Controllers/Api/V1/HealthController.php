<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ResilientCacheStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Ilova va bazani tekshiradi (readiness). Baza ishlamasa 503.
     */
    public function index(): JsonResponse
    {
        $databaseUp = $this->databaseIsUp();

        return response()->json([
            'status' => $databaseUp ? 'ok' : 'degraded',
            // kesh holati ma'lumot uchun: Redis o'chsa ham ilova ishlaydi (zaxira kesh), tayyorlik faqat bazaga bog'liq (D-43).
            'checks' => ['database' => $databaseUp ? 'ok' : 'down', 'cache' => $this->cacheState()],
            'version' => config('library.version'),
        ], $databaseUp ? 200 : 503);
    }

    /**
     * Faqat jarayon tirikligi (liveness). Bazaga tegmaydi (D-19).
     */
    public function live(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'version' => config('library.version'),
        ]);
    }

    /**
     * ok: Redis javob beryapti; degraded: Redis o'chiq, zaxira kesh ishlayapti; local: Redis ishlatilmaydi.
     */
    private function cacheState(): string
    {
        if (! in_array(config('cache.default'), ['redis', 'failover', 'resilient'], true)) {
            return 'local';
        }

        // Redis har safar o'zi tekshiriladi (circuit'ga qaramasdan): qaytganini darhol ko'rsatadi va circuit'ni yopadi.
        try {
            Cache::store('redis')->get('health-probe');
            ResilientCacheStore::closeCircuit();

            return 'ok';
        } catch (Throwable) {
            ResilientCacheStore::openCircuit();

            return 'degraded';
        }
    }

    private function databaseIsUp(): bool
    {
        try {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET statement_timeout = 2000');
            }

            DB::select('select 1');

            return true;
        } catch (Throwable) {
            DB::disconnect();

            return false;
        }
    }
}
