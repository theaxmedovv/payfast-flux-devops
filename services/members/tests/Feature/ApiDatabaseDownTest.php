<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RefreshDatabase ishlatilmaydi: ulanish ataylab buziladi (HealthDatabaseDownTest kabi).
 */
class ApiDatabaseDownTest extends TestCase
{
    public function test_liveness_stays_200_when_database_is_down(): void
    {
        $this->breakDatabaseConnection();

        $this->getJson('/health/live')->assertOk();
    }

    public function test_api_returns_503_db_unavailable_without_stack_trace(): void
    {
        $this->breakDatabaseConnection();

        $response = $this->api()->getJson('/api/v1/members');

        $response->assertStatus(503)->assertJsonPath('error.code', 'DB_UNAVAILABLE');
        $this->assertStringNotContainsString('trace', $response->getContent());
    }

    private function breakDatabaseConnection(): void
    {
        // Yopiq port: ulanish darhol rad etiladi, test osilib qolmaydi.
        config([
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => '1',
        ]);
        DB::purge();
    }
}
