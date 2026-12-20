<?php

namespace Tests\Feature;

use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\FakeBooks;
use Tests\Support\FakeMembers;
use Tests\Support\FakeServices;
use Tests\TestCase;

/**
 * loans va books servislari orasidagi chegara (D-41): books javob bermasa, noma'lum kitob,
 * va ichki endpoint books servisi uchun to'g'ri javob beradi.
 */
class BooksServiceIntegrationTest extends TestCase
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

    public function test_unknown_book_is_a_validation_error(): void
    {
        $member = $this->members->add();

        $this->api()->postJson('/api/v1/loans', ['book_id' => 999, 'member_id' => $member->id])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['book_id']]]);

        $this->assertSame(0, Loan::count());
    }

    public function test_books_service_down_returns_503_and_creates_no_loan(): void
    {
        $member = $this->members->add();
        $book = $this->books->add(2);
        $this->books->down = true;

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'DEPENDENCY_UNAVAILABLE');

        $this->assertSame(0, Loan::count());
    }

    public function test_failed_loan_insert_releases_the_reserved_copy(): void
    {
        $member = $this->members->add();
        $book = $this->books->add(2);

        // band qilingandan keyin berilma yozilmaydi (masalan, baza xatosi): nusxa qaytarilishi kerak.
        Loan::creating(function (): void {
            throw new RuntimeException("yozib bo'lmadi");
        });

        $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])
            ->assertStatus(500)->assertJsonPath('error.code', 'INTERNAL_ERROR');

        $this->assertSame(2, $this->books->available($book));
        $this->assertSame(["reserve:$book", "release:$book"], array_values(array_filter(
            $this->books->calls,
            fn (string $call) => $call !== "show:$book",
        )));
        $this->assertSame(0, Loan::count());
    }

    public function test_return_fails_with_503_and_keeps_loan_active_when_books_is_down(): void
    {
        $member = $this->members->add();
        $book = $this->books->add(1);
        $loanId = $this->api()->postJson('/api/v1/loans', ['book_id' => $book, 'member_id' => $member->id])
            ->assertCreated()->json('data.id');

        $this->books->down = true;

        $this->api()->postJson("/api/v1/loans/$loanId/return")
            ->assertStatus(503)->assertJsonPath('error.code', 'DEPENDENCY_UNAVAILABLE');

        $this->assertNull(Loan::find($loanId)->returned_at);

        $this->books->down = false;
        $this->api()->postJson("/api/v1/loans/$loanId/return")->assertOk();
        $this->assertSame(1, $this->books->available($book));
    }

    public function test_internal_summary_counts_active_and_total_loans(): void
    {
        Loan::factory()->create(['book_id' => 7]);
        Loan::factory()->returned()->create(['book_id' => 7]);
        Loan::factory()->create(['book_id' => 8]);

        $this->api()->getJson('/api/v1/internal/loans/by-book/7')
            ->assertOk()->assertExactJson(['data' => ['active' => 1, 'total' => 2]]);

        $this->api()->getJson('/api/v1/internal/loans/by-book/9')
            ->assertOk()->assertExactJson(['data' => ['active' => 0, 'total' => 0]]);
    }

    public function test_internal_endpoint_requires_token(): void
    {
        $this->getJson('/api/v1/internal/loans/by-book/7')->assertStatus(401);
    }
}
