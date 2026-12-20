<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** T17: tokensiz va noto'g'ri token bilan so'rov: 401 (NFR-9). */
    public function test_t17_nfr9_requires_valid_token_on_api_endpoints(): void
    {
        $endpoints = [
            ['GET', '/api/v1/loans'],
            ['POST', '/api/v1/loans'],
            ['POST', '/api/v1/loans/1/return'],
            ['GET', '/api/v1/members/1/loans'],
            ['GET', '/api/v1/members/1/fines'],
            ['GET', '/api/v1/internal/loans/by-member/1'],
            ['GET', '/api/v1/internal/loans/by-member/1/for-deletion'],
            ['POST', '/api/v1/fines/1/pay'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)
                ->assertStatus(401)
                ->assertJsonPath('error.code', 'UNAUTHORIZED');

            $this->withToken('noto-g-ri-token')->json($method, $uri)->assertStatus(401);
        }

        $this->api()->getJson('/api/v1/loans')->assertOk();
    }
}
