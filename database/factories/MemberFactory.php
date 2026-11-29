<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+998'.fake()->numerify('9########'),
            'status' => Member::STATUS_ACTIVE,
        ];
    }

    public function blocked(): static
    {
        return $this->state(fn () => ['status' => Member::STATUS_BLOCKED]);
    }
}
