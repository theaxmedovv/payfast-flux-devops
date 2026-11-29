<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    protected $model = Book::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(1, 5);

        return [
            'isbn' => fake()->unique()->numerify('978##########'),
            'title' => rtrim(fake()->sentence(3), '.'),
            'author' => fake()->name(),
            'published_year' => fake()->numberBetween(1900, 2024),
            'total_copies' => $total,
            'available_copies' => $total,
        ];
    }

    /**
     * Nusxa soni va bo'sh nusxalar soni (BR-1 sinovlari uchun).
     */
    public function copies(int $total, ?int $available = null): static
    {
        return $this->state(fn () => [
            'total_copies' => $total,
            'available_copies' => $available ?? $total,
        ]);
    }
}
