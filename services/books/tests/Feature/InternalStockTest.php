<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * loans servisi uchun ichki endpointlar: nusxani band qilish va qaytarish (BR-1, D-41).
 */
class InternalStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_reserve_decrements_available_copies(): void
    {
        $book = Book::factory()->copies(2)->create();

        $this->api()->postJson("/api/v1/internal/books/{$book->id}/reserve")->assertNoContent();

        $this->assertSame(1, $book->fresh()->available_copies);
    }

    public function test_reserve_without_copies_is_409_and_changes_nothing(): void
    {
        $book = Book::factory()->copies(1, 0)->create();

        $this->api()->postJson("/api/v1/internal/books/{$book->id}/reserve")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'NO_COPIES_AVAILABLE')
            ->assertJsonPath('error.details.book_id', $book->id);

        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_reserve_unknown_book_is_404(): void
    {
        $this->api()->postJson('/api/v1/internal/books/999999/reserve')
            ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_release_increments_available_copies(): void
    {
        $book = Book::factory()->copies(2, 0)->create();

        $this->api()->postJson("/api/v1/internal/books/{$book->id}/release")->assertNoContent();

        $this->assertSame(1, $book->fresh()->available_copies);
    }

    public function test_release_of_deleted_book_is_a_noop(): void
    {
        $this->api()->postJson('/api/v1/internal/books/999999/release')->assertNoContent();
    }

    public function test_show_returns_the_book_and_unknown_is_404(): void
    {
        $book = Book::factory()->create();

        $this->api()->getJson("/api/v1/internal/books/{$book->id}")
            ->assertOk()->assertJsonPath('data.id', $book->id);
        $this->api()->getJson('/api/v1/internal/books/999999')->assertNotFound();
    }

    public function test_internal_endpoints_require_token(): void
    {
        $book = Book::factory()->create();

        $this->postJson("/api/v1/internal/books/{$book->id}/reserve")->assertUnauthorized();
        $this->postJson("/api/v1/internal/books/{$book->id}/release")->assertUnauthorized();
        $this->assertSame($book->total_copies, $book->fresh()->available_copies);
    }

    public function test_concurrent_style_reserves_never_go_below_zero(): void
    {
        $book = Book::factory()->copies(2)->create();

        foreach (range(1, 5) as $i) {
            $this->api()->postJson("/api/v1/internal/books/{$book->id}/reserve");
        }

        $this->assertSame(0, $book->fresh()->available_copies);
    }
}
