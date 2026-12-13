<?php

namespace Tests\Feature;

use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeBooks;
use Tests\Support\FakeMember;
use Tests\Support\FakeMembers;
use Tests\Support\FakeServices;
use Tests\TestCase;

class LoanApiTest extends TestCase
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

    private function issue(int $book, FakeMember $member)
    {
        return $this->api()->postJson('/api/v1/loans', [
            'book_id' => $book,
            'member_id' => $member->id,
        ]);
    }

    /** T08: kitob berish: 201, available_copies 1 ga kamayadi, due_date = bugun + LOAN_DAYS (FR-4). */
    public function test_t08_fr4_issues_book_and_decrements_available_copies(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 10:00', 'Asia/Tashkent'));
        $book = $this->books->add(2);
        $member = $this->members->add();

        $this->issue($book, $member)
            ->assertCreated()
            ->assertJsonPath('data.book_id', $book)
            ->assertJsonPath('data.member_id', $member->id)
            ->assertJsonPath('data.due_date', '2026-12-16')
            ->assertJsonPath('data.returned_at', null);

        $this->assertSame(1, $this->books->available($book));
    }

    /** T09: available_copies = 0: 409 NO_COPIES_AVAILABLE, bazada hech narsa o'zgarmaydi (BR-1). */
    public function test_t09_br1_cannot_issue_book_without_copies(): void
    {
        $book = $this->books->add(0);
        $member = $this->members->add();

        $this->issue($book, $member)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'NO_COPIES_AVAILABLE')
            ->assertJsonPath('error.details.book_id', $book);

        $this->assertSame(0, Loan::count());
        $this->assertSame(0, $this->books->available($book));
    }

    /** T10: a'zoda 3 ta aktiv berilma bor: 4-si 409 LOAN_LIMIT_REACHED (BR-2). */
    public function test_t10_br2_member_cannot_exceed_active_loan_limit(): void
    {
        $member = $this->members->add();
        Loan::factory()->count(3)->create(['member_id' => $member->id]);
        $book = $this->books->add(5);

        $this->issue($book, $member)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'LOAN_LIMIT_REACHED')
            ->assertJsonPath('error.details.max_active_loans', 3);

        $this->assertSame(5, $this->books->available($book));
    }

    /** T11: qaytarilgan berilmalar limitga kirmaydi: 3 ta olib, 1 tasini qaytargach yana olish mumkin (BR-2). */
    public function test_t11_br2_returned_loans_do_not_count_towards_limit(): void
    {
        $member = $this->members->add();
        $books = [$this->books->add(2), $this->books->add(2), $this->books->add(2), $this->books->add(2)];

        $loanIds = [];
        foreach (array_slice($books, 0, 3) as $book) {
            $loanIds[] = $this->issue($book, $member)->assertCreated()->json('data.id');
        }

        $this->issue($books[3], $member)->assertStatus(409)->assertJsonPath('error.code', 'LOAN_LIMIT_REACHED');

        $this->api()->postJson("/api/v1/loans/{$loanIds[0]}/return")->assertOk();

        $this->issue($books[3], $member)->assertCreated();
    }

    /** T12: bloklangan a'zo: 409 MEMBER_BLOCKED (BR-5). */
    public function test_t12_br5_blocked_member_cannot_borrow(): void
    {
        $member = $this->members->add('blocked');
        $book = $this->books->add(2);

        $this->issue($book, $member)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'MEMBER_BLOCKED');

        $this->assertSame(2, $this->books->available($book));
    }

    /** T13: bir kitobni qaytarmasdan ikkinchi marta olish: 409 ALREADY_BORROWED (BR-6). */
    public function test_t13_br6_member_cannot_borrow_second_copy_of_same_book(): void
    {
        $member = $this->members->add();
        $book = $this->books->add(2);

        $this->issue($book, $member)->assertCreated();
        $this->issue($book, $member)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ALREADY_BORROWED');

        $this->assertSame(1, $this->books->available($book));
    }

    /** T14: qaytarish: 200, returned_at to'ladi, available_copies 1 ga oshadi (FR-5). */
    public function test_t14_fr5_returns_book_and_increments_available_copies(): void
    {
        $book = $this->books->add(2);
        $member = $this->members->add();
        $loanId = $this->issue($book, $member)->json('data.id');

        $this->api()->postJson("/api/v1/loans/{$loanId}/return")
            ->assertOk()
            ->assertJsonPath('data.loan.id', $loanId)
            ->assertJsonPath('data.fine', null);

        $this->assertNotNull(Loan::find($loanId)->returned_at);
        $this->assertSame(2, $this->books->available($book));
    }

    /** T15: ikkinchi marta qaytarish: 409 ALREADY_RETURNED (BR-7). */
    public function test_t15_br7_cannot_return_same_loan_twice(): void
    {
        $book = $this->books->add(1);
        $member = $this->members->add();
        $loanId = $this->issue($book, $member)->json('data.id');

        $this->api()->postJson("/api/v1/loans/{$loanId}/return")->assertOk();
        $this->api()->postJson("/api/v1/loans/{$loanId}/return")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ALREADY_RETURNED');

        $this->assertSame(1, $this->books->available($book));
    }

    /** T16: 3 kun kechikib qaytarish: fines da 3 kun, 3 000 so'm, stavka nusxasi (BR-3). */
    public function test_t16_br3_late_return_creates_fine_with_rate_copy(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 10:00', 'Asia/Tashkent'));
        $book = $this->books->add(1);
        $member = $this->members->add();
        $loanId = $this->issue($book, $member)->assertJsonPath('data.due_date', '2026-12-16')->json('data.id');

        // Muddat 2026-12-16; 2026-12-19 kuni qaytariladi: 3 kun kechikish.
        $this->travelTo(Carbon::parse('2026-12-19 10:00', 'Asia/Tashkent'));

        $this->api()->postJson("/api/v1/loans/{$loanId}/return")
            ->assertOk()
            ->assertJsonPath('data.fine.days_overdue', 3)
            ->assertJsonPath('data.fine.rate_per_day', 1000)
            ->assertJsonPath('data.fine.amount', 3000)
            ->assertJsonPath('data.fine.paid_at', null);

        $this->assertDatabaseHas('fines', ['loan_id' => $loanId, 'days_overdue' => 3, 'rate_per_day' => 1000, 'amount' => 3000]);
    }
}
