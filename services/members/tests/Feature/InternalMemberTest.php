<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * loans servisi uchun ichki endpoint: a'zo mavjudligi va holati (D-44).
 */
class InternalMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_id_and_status(): void
    {
        $active = Member::factory()->create();
        $blocked = Member::factory()->blocked()->create();

        $this->api()->getJson("/api/v1/internal/members/{$active->id}")
            ->assertOk()->assertExactJson(['data' => ['id' => $active->id, 'status' => 'active']]);
        $this->api()->getJson("/api/v1/internal/members/{$blocked->id}")
            ->assertOk()->assertJsonPath('data.status', 'blocked');
    }

    public function test_unknown_member_is_404(): void
    {
        $this->api()->getJson('/api/v1/internal/members/999999')
            ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_internal_endpoint_is_not_rate_limited(): void
    {
        config(['library.rate_limit' => 1]);
        $member = Member::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->api()->getJson("/api/v1/internal/members/{$member->id}")->assertOk();
        }
    }
}
