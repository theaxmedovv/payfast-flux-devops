<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Zaxira testlar: a'zolar uchun BR-8. Kitob qoidalari (BR-8 kitob, BR-9) books servisi testlarida.
 */
class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_br8_cannot_delete_member_with_active_loans(): void
    {
        $member = Member::factory()->create();
        Loan::factory()->create(['member_id' => $member->id]);

        $this->api()->deleteJson("/api/v1/members/{$member->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'HAS_ACTIVE_LOANS');
        $this->assertDatabaseHas('members', ['id' => $member->id]);
    }

    public function test_br8_returned_loans_do_not_block_but_history_does(): void
    {
        $loan = Loan::factory()->returned()->create();

        $this->api()->deleteJson("/api/v1/members/{$loan->member_id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'HAS_LOAN_HISTORY');
    }
}
