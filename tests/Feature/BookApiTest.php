<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    /** T03: to'g'ri kitob qo'shiladi, available_copies = total_copies (FR-1). */
    public function test_t03_fr1_creates_book_with_all_copies_available(): void
    {
        $response = $this->api()->postJson('/api/v1/books', [
            'isbn' => '978-0-13-235088-4',
            'title' => '  Clean Code  ',
            'author' => 'Robert C. Martin',
            'published_year' => 2008,
            'total_copies' => 3,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.isbn', '9780132350884')
            ->assertJsonPath('data.title', 'Clean Code')
            ->assertJsonPath('data.total_copies', 3)
            ->assertJsonPath('data.available_copies', 3);

        $this->assertDatabaseHas('books', ['isbn' => '9780132350884', 'available_copies' => 3]);
    }

    /** T04: bo'sh title, total_copies = -1, isbn = abc: 422, har bir maydon uchun xato (BR-4). */
    public function test_t04_br4_rejects_invalid_book_with_error_per_field(): void
    {
        $response = $this->api()->postJson('/api/v1/books', [
            'isbn' => 'abc',
            'title' => '',
            'author' => 'Muallif',
            'total_copies' => -1,
        ]);

        $response->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR');
        $this->assertEqualsCanonicalizing(
            ['isbn', 'title', 'total_copies'],
            array_keys($response->json('error.details')),
        );
        $this->assertSame(0, Book::count());
    }

    /** T05: takroriy ISBN: 422 (BR-4). */
    public function test_t05_br4_rejects_duplicate_isbn(): void
    {
        Book::factory()->create(['isbn' => '9780132350884']);

        $this->api()->postJson('/api/v1/books', [
            'isbn' => '978-0132350884',
            'title' => 'Boshqa kitob',
            'author' => 'Muallif',
            'total_copies' => 1,
        ])->assertStatus(422)->assertJsonStructure(['error' => ['code', 'message', 'details' => ['isbn']]]);
    }

    /** T06: qidiruv nom va muallif bo'yicha qisman va katta-kichik harfga befarq (FR-2). */
    public function test_t06_fr2_search_is_partial_case_insensitive_and_paginated(): void
    {
        Book::factory()->create(['title' => "O'tkan kunlar", 'author' => 'Abdulla Qodiriy', 'isbn' => '9789943000001']);
        Book::factory()->create(['title' => 'Mehrobdan chayon', 'author' => 'Abdulla Qodiriy', 'isbn' => '9789943000002']);
        Book::factory()->create(['title' => 'Clean Code', 'author' => 'Robert Martin', 'isbn' => '9780132350884']);

        $this->api()->getJson('/api/v1/books?q=KUNL')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', "O'tkan kunlar");

        $this->api()->getJson('/api/v1/books?q=qodiriy')->assertOk()->assertJsonCount(2, 'data');

        $this->api()->getJson('/api/v1/books?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'per_page', 'total']])
            ->assertJsonPath('meta.total', 3);
    }
}
