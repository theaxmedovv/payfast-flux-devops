<?php

namespace Tests\Feature;

use App\Models\Fine;
use App\Models\Loan;
use App\Support\MemberLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeBooks;
use Tests\Support\FakeMembers;
use Tests\Support\FakeServices;
use Tests\TestCase;

/**
 * loans va members servislari orasidagi chegara (D-44): a'zo holati members servisidan o'qiladi,
 * members javob bermasa berilmaydi, limit va bloklash qoidalari ishlaydi, ichki endpointlar members uchun javob beradi.
 */
class MembersServiceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private FakeBooks $books;

    private FakeMembers $members;

    protected function setUp(): void
    {
        parent::setUp();

        $fake = FakeServices::install();
        $this->books = $fake->books;
        $this->members = $fake->members;
    }

    public function test_unknown_member_is_a_validation_error_and_reserves_nothing(): void
    {
        $book = $this->books->add(2);

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => 999])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['member_id']]]);

        $this->assertSame(2, $this->books->available($book));
        $this->assertSame(0, Loan::count());
    }

    public function test_member_being_deleted_cannot_borrow(): void
    {
        $member = $this->members->add('deleting');
        $book = $this->books->add(2);

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['member_id']]]);

        $this->assertSame(2, $this->books->available($book));
    }

    public function test_blocked_member_is_rejected_before_a_copy_is_reserved(): void
    {
        $member = $this->members->add('blocked');
        $book = $this->books->add(2);

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])
            ->assertStatus(409)->assertJsonPath('error.code', 'MEMBER_BLOCKED');

        $this->assertNotContains("reserve:$book", $this->books->calls);
        $this->assertSame(2, $this->books->available($book));
    }

    public function test_members_service_down_returns_503_and_reserves_nothing(): void
    {
        $member = $this->members->add();
        $book = $this->books->add(2);
        $this->members->down = true;

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'DEPENDENCY_UNAVAILABLE')
            ->assertJsonPath('error.details.service', 'members');

        $this->assertSame(0, Loan::count());
        $this->assertNotContains("reserve:$book", $this->books->calls);
        $this->assertSame(2, $this->books->available($book));
    }

    /** Blokdan chiqarilgan a'zo yana ola oladi: holat har berishda members'dan o'qiladi. */
    public function test_status_change_in_members_takes_effect_on_next_loan(): void
    {
        $member = $this->members->add('blocked');
        $book = $this->books->add(3);

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])->assertStatus(409);

        $this->members->status[$member->id] = 'active';

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])->assertCreated();
    }

    public function test_member_loans_and_fines_return_404_for_unknown_member(): void
    {
        $this->api()->getJson('/api/v1/members/999/loans')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $this->api()->getJson('/api/v1/members/999/fines')->assertNotFound();
    }

    public function test_member_loans_and_fines_are_listed(): void
    {
        $member = $this->members->add();
        $loan = Loan::factory()->create(['member_id' => $member->id]);
        Loan::factory()->create(['member_id' => $member->id + 100]);
        Fine::create(['loan_id' => $loan->id, 'days_overdue' => 2, 'rate_per_day' => 1000, 'amount' => 2000]);

        $this->api()->getJson("/api/v1/members/{$member->id}/loans")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $loan->id);
        $this->api()->getJson("/api/v1/members/{$member->id}/fines")
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_internal_member_summary_counts_active_and_total(): void
    {
        Loan::factory()->create(['member_id' => 5]);
        Loan::factory()->returned()->create(['member_id' => 5]);
        Loan::factory()->create(['member_id' => 6]);

        $this->api()->getJson('/api/v1/internal/loans/by-member/5')
            ->assertOk()->assertExactJson(['data' => ['active' => 1, 'total' => 2]]);
        $this->api()->getJson('/api/v1/internal/loans/by-member/5/for-deletion')
            ->assertOk()->assertExactJson(['data' => ['active' => 1, 'total' => 2]]);
        $this->api()->getJson('/api/v1/internal/loans/by-member/9/for-deletion')
            ->assertOk()->assertExactJson(['data' => ['active' => 0, 'total' => 0]]);
    }

    public function test_internal_member_endpoints_require_token(): void
    {
        $this->getJson('/api/v1/internal/loans/by-member/5')->assertStatus(401);
        $this->getJson('/api/v1/internal/loans/by-member/5/for-deletion')->assertStatus(401);
    }

    /** Berish va o'chirishdan oldingi hisob bir xil kalitni oladi; boshqa a'zoning kaliti boshqa. */
    public function test_member_lock_is_exclusive_per_member_across_connections(): void
    {
        DB::purge('pgsql_other');
        config(['database.connections.pgsql_other' => config('database.connections.pgsql')]);

        // RefreshDatabase tranzaksiyasi ichida bu ulanish qulfni ushlab turadi.
        MemberLock::acquire(42);

        $other = DB::connection('pgsql_other');
        $other->beginTransaction();
        try {
            $sameMember = $other->selectOne('SELECT pg_try_advisory_xact_lock(hashtextextended(?, 0)) AS ok', [MemberLock::key(42)]);
            $otherMember = $other->selectOne('SELECT pg_try_advisory_xact_lock(hashtextextended(?, 0)) AS ok', [MemberLock::key(43)]);
        } finally {
            $other->rollBack();
        }

        $this->assertFalse($sameMember->ok, "Bir a'zo uchun qulf ikkinchi ulanishga berilmasligi kerak");
        $this->assertTrue($otherMember->ok, "Boshqa a'zo kutmasligi kerak");
    }
}
