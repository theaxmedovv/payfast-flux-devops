<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberApiTest extends TestCase
{
    use RefreshDatabase;

    /** T07: noto'g'ri yoki takroriy email bilan a'zo: 422 (BR-4). */
    public function test_t07_br4_rejects_invalid_or_duplicate_email(): void
    {
        Member::factory()->create(['email' => 'bor@example.com']);

        $this->api()->postJson('/api/v1/members', ['full_name' => 'A', 'email' => 'xato', 'phone' => '12345'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['full_name', 'email', 'phone']]]);

        $this->api()->postJson('/api/v1/members', ['full_name' => "Yangi A'zo", 'email' => 'BOR@example.com'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['email']]]);
    }
}
