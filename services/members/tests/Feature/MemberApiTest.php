<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemberApiTest extends TestCase
{
    use RefreshDatabase;

    /** loans servisining berilmalar soni: [aktiv, jami]; null bo'lsa servis o'chiq. */
    private function fakeLoans(?array $counts): void
    {
        Http::fake(function (Request $request) use ($counts) {
            if ($counts === null) {
                throw new ConnectionException("loans servisi o'chiq");
            }

            return Http::response(['data' => ['active' => $counts[0], 'total' => $counts[1]]], 200);
        });
    }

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

    public function test_creates_updates_blocks_and_unblocks_member(): void
    {
        $id = $this->api()->postJson('/api/v1/members', ['full_name' => 'Ali Valiyev', 'email' => 'Ali@Example.com'])
            ->assertCreated()
            ->assertJsonPath('data.email', 'ali@example.com')
            ->assertJsonPath('data.status', 'active')
            ->json('data.id');

        $this->api()->patchJson("/api/v1/members/$id", ['status' => 'blocked'])
            ->assertOk()->assertJsonPath('data.status', 'blocked');
        $this->api()->patchJson("/api/v1/members/$id", ['status' => 'active', 'full_name' => 'Ali V.'])
            ->assertOk()->assertJsonPath('data.status', 'active')->assertJsonPath('data.full_name', 'Ali V.');
        $this->api()->patchJson("/api/v1/members/$id", ['status' => 'deleting'])->assertStatus(422);
    }

    public function test_show_includes_active_loans_count_from_loans_service(): void
    {
        $member = Member::factory()->create();
        $this->fakeLoans([2, 5]);

        $this->api()->getJson("/api/v1/members/{$member->id}")
            ->assertOk()->assertJsonPath('data.active_loans_count', 2);
    }

    public function test_show_still_works_when_loans_service_is_down(): void
    {
        $member = Member::factory()->create();
        $this->fakeLoans(null);

        $this->api()->getJson("/api/v1/members/{$member->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.active_loans_count', null);
    }

    /** BR-8: aktiv berilmasi bor a'zo o'chirilmaydi; holat avvalgisiga qaytadi (kompensatsiya). */
    public function test_br8_member_with_active_loans_is_not_deleted_and_status_is_restored(): void
    {
        $member = Member::factory()->blocked()->create();
        $this->fakeLoans([1, 1]);

        $this->api()->deleteJson("/api/v1/members/{$member->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'HAS_ACTIVE_LOANS')
            ->assertJsonPath('error.details.active_loans', 1);

        $this->assertSame('blocked', $member->fresh()->status);
    }

    public function test_member_with_loan_history_is_not_deleted(): void
    {
        $member = Member::factory()->create();
        $this->fakeLoans([0, 3]);

        $this->api()->deleteJson("/api/v1/members/{$member->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'HAS_LOAN_HISTORY');

        $this->assertSame('active', $member->fresh()->status);
    }

    public function test_member_without_loans_is_deleted(): void
    {
        $member = Member::factory()->create();
        $this->fakeLoans([0, 0]);

        $this->api()->deleteJson("/api/v1/members/{$member->id}")->assertNoContent();

        $this->assertNull(Member::find($member->id));
    }

    /** loans o'chiq bo'lsa, a'zo o'chirilmaydi (503) va "deleting" holatida qolib ketmaydi. */
    public function test_delete_with_loans_service_down_is_503_and_member_stays_active(): void
    {
        $member = Member::factory()->create();
        $this->fakeLoans(null);

        $this->api()->deleteJson("/api/v1/members/{$member->id}")
            ->assertStatus(503)->assertJsonPath('error.code', 'DEPENDENCY_UNAVAILABLE');

        $this->assertSame('active', $member->fresh()->status);
    }

    /** O'chirish paytida a'zo loans'ga "deleting" bo'lib ko'rinadi (yangi berilma berilmasligi uchun). */
    public function test_member_is_marked_deleting_while_loans_service_is_asked(): void
    {
        $member = Member::factory()->create();
        $seen = null;

        Http::fake(function (Request $request) use ($member, &$seen) {
            $seen = Member::find($member->id)->status;

            return Http::response(['data' => ['active' => 0, 'total' => 0]], 200);
        });

        $this->api()->deleteJson("/api/v1/members/{$member->id}")->assertNoContent();

        $this->assertSame('deleting', $seen);
    }

    public function test_deleting_member_cannot_be_deleted_again_or_edited(): void
    {
        $member = Member::factory()->create(['status' => 'deleting']);
        $this->fakeLoans([0, 0]);

        $this->api()->deleteJson("/api/v1/members/{$member->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'DELETE_IN_PROGRESS');
        $this->api()->patchJson("/api/v1/members/{$member->id}", ['full_name' => 'Yangi nom'])
            ->assertStatus(409)->assertJsonPath('error.code', 'DELETE_IN_PROGRESS');

        $this->assertSame('deleting', $member->fresh()->status);
    }

    public function test_unknown_member_is_404(): void
    {
        $this->api()->deleteJson('/api/v1/members/999999')->assertNotFound();
    }
}
