<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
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
            'checks' => ['database' => $databaseUp ? 'ok' : 'down'],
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
