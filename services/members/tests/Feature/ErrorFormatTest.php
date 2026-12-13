<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Yagona xato formati: 401, 404, 429 va 500 (stack trace chiqmaydi).
 */
class ErrorFormatTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_member_id_is_404_in_unified_format(): void
    {
        $this->api()->getJson('/api/v1/members/999999')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonStructure(['error' => ['code', 'message', 'details']]);
    }

    public function test_unknown_path_is_404_with_token_and_401_without(): void
    {
        // api() tokenni test ob'ektida saqlab qoladi, shuning uchun tokensiz so'rov birinchi.
        $this->getJson('/api/v1/unknown')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHORIZED');
        $this->api()->getJson('/api/v1/unknown')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_unauthorized_response_never_contains_stack_trace(): void
    {
        $content = $this->getJson('/api/v1/members')->assertUnauthorized()->getContent();

        $this->assertStringNotContainsString('trace', $content);
        $this->assertStringNotContainsString('.php', $content);
    }

    public function test_unexpected_errors_are_json_500_without_trace(): void
    {
        config(['app.debug' => true]);
        $this->app['router']->get('/boom', fn () => throw new \RuntimeException('maxfiy ma\'lumot'));

        $response = $this->getJson('/boom')->assertStatus(500)->assertJsonPath('error.code', 'INTERNAL_ERROR');

        $this->assertStringNotContainsString('maxfiy', $response->getContent());
        $this->assertStringNotContainsString('trace', $response->getContent());
    }

    public function test_rate_limit_returns_429_in_unified_format(): void
    {
        config(['library.rate_limit' => 3]);
        Member::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->api()->getJson('/api/v1/members')->assertOk();
        }

        $this->api()->getJson('/api/v1/members')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS')
            ->assertHeader('Retry-After');
    }
}
