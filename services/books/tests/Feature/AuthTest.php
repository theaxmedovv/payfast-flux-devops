<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** T17: tokensiz va noto'g'ri token bilan so'rov: 401 (NFR-9), ichki endpointlar ham. */
    public function test_t17_nfr9_requires_valid_token_on_api_endpoints(): void
    {
        $endpoints = [
            ['GET', '/api/v1/books'],
            ['POST', '/api/v1/books'],
            ['GET', '/api/v1/books/1'],
            ['PATCH', '/api/v1/books/1'],
            ['DELETE', '/api/v1/books/1'],
            ['GET', '/api/v1/internal/books/1'],
            ['POST', '/api/v1/internal/books/1/reserve'],
            ['POST', '/api/v1/internal/books/1/release'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)
                ->assertStatus(401)
                ->assertJsonPath('error.code', 'UNAUTHORIZED');

            $this->withToken('noto-g-ri-token')->json($method, $uri)->assertStatus(401);
        }

        $this->api()->getJson('/api/v1/books')->assertOk();
    }
}
