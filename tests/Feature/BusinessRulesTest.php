<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Zaxira testlar: BR-8, BR-9 va qidiruvdagi regressiya (T01-T20 dan tashqari).
 */
class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_br8_cannot_delete_book_with_active_loan(): void
    {
        $loan = Loan::factory()->create();

        $this->api()->deleteJson("/api/v1/books/{$loan->book_id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'HAS_ACTIVE_LOANS');
        $this->assertDatabaseHas('books', ['id' => $loan->book_id]);
    }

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

    public function test_br9_cannot_reduce_total_copies_below_copies_on_loan(): void
    {
        $book = Book::factory()->copies(3, 1)->create(); // 2 nusxa qo'lda

        $this->api()->patchJson("/api/v1/books/{$book->id}", ['total_copies' => 1])
            ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['total_copies']]]);

        $this->api()->patchJson("/api/v1/books/{$book->id}", ['total_copies' => 5])
            ->assertOk()->assertJsonPath('data.available_copies', 3);
    }

    public function test_search_with_only_dashes_does_not_match_every_isbn(): void
    {
        Book::factory()->count(2)->create();

        $this->api()->getJson('/api/v1/books?q=-')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        Book::factory()->create(['title' => '100% Laravel']);
        Book::factory()->create(['title' => 'Boshqa kitob']);

        $this->api()->getJson('/api/v1/books?q=%25')->assertOk()->assertJsonCount(1, 'data');
    }
}
