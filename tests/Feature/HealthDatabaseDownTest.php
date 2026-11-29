<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RefreshDatabase ishlatilmaydi: ulanish ataylab buziladi.
 */
class HealthDatabaseDownTest extends TestCase
{
    /** T02: baza ulanmasa /health 503 va database: down qaytaradi (NFR-1). */
    public function test_t02_nfr1_health_returns_503_when_database_is_down(): void
    {
        // Yopiq port: ulanish darhol rad etiladi, test osilib qolmaydi.
        config([
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => '1',
        ]);
        DB::purge();

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertJson([
                'status' => 'degraded',
                'checks' => ['database' => 'down'],
            ]);
    }
}
