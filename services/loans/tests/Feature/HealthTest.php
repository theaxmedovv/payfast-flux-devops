<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    /** T01: baza ishlaganda /health 200 va database: ok qaytaradi (NFR-1). */
    public function test_t01_nfr1_health_returns_200_when_database_is_up(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'checks' => ['database' => 'ok'],
                'version' => config('library.version'),
            ]);
    }
}
