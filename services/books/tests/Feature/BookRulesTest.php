<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Kitob qoidalari: BR-8 (o'chirish), BR-9 (nusxalar soni), qidiruv; berilmalar loans servisidan so'raladi (D-41).
 */
class BookRulesTest extends TestCase
{
    use RefreshDatabase;

    private function fakeLoans(int $active, int $total): void
    {
        Http::fake(fn (Request $request) => str_contains($request->url(), '/internal/loans/by-book/')
            ? Http::response(['data' => ['active' => $active, 'total' => $total]], 200)
            : Http::response([], 404));
    }

    public function test_br8_cannot_delete_book_with_active_loan(): void
    {
        $this->fakeLoans(active: 1, total: 1);
        $book = Book::factory()->create();

        $this->api()->deleteJson("/api/v1/books/{$book->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'HAS_ACTIVE_LOANS');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_br8_loan_history_blocks_deletion(): void
    {
        $this->fakeLoans(active: 0, total: 2);
        $book = Book::factory()->create();

        $this->api()->deleteJson("/api/v1/books/{$book->id}")
            ->assertStatus(409)->assertJsonPath('error.code', 'HAS_LOAN_HISTORY');
    }

    public function test_book_without_loans_is_deleted(): void
    {
        $this->fakeLoans(active: 0, total: 0);
        $book = Book::factory()->create();

        $this->api()->deleteJson("/api/v1/books/{$book->id}")->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_delete_returns_503_and_keeps_book_when_loans_service_is_down(): void
    {
        Http::fake(fn () => throw new ConnectionException('loans servisi o\'chiq'));
        $book = Book::factory()->create();

        $this->api()->deleteJson("/api/v1/books/{$book->id}")
            ->assertStatus(503)->assertJsonPath('error.code', 'DEPENDENCY_UNAVAILABLE');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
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
