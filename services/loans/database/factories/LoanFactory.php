<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issuedAt = now();

        return [
            // Kitob books servisida: bu yerda faqat raqamli ID saqlanadi (D-41).
            'book_id' => fake()->numberBetween(1, 1_000_000),
            'member_id' => Member::factory(),
            'issued_at' => $issuedAt,
            'due_date' => $issuedAt->copy()
                ->setTimezone(config('library.timezone'))
                ->addDays(config('library.loan_days'))
                ->toDateString(),
            'returned_at' => null,
        ];
    }

    /**
     * Muddati $days kun oldin o'tgan, hali qaytarilmagan berilma.
     */
    public function overdue(int $days = 1): static
    {
        return $this->state(function () use ($days) {
            $dueDate = now(config('library.timezone'))->startOfDay()->subDays($days);

            return [
                'issued_at' => now()->subDays(config('library.loan_days') + $days),
                'due_date' => $dueDate->toDateString(),
                'returned_at' => null,
            ];
        });
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes) => [
            'returned_at' => Carbon::parse($attributes['issued_at'])->addHour(),
        ]);
    }
}
