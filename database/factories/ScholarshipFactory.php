<?php

namespace Database\Factories;

use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

class ScholarshipFactory extends Factory
{
    protected $model = Scholarship::class;

    public function definition(): array
    {
        return [
            'title_en' => fake()->words(3, true),
            'title_ar' => 'منحة '.fake()->numberBetween(1, 999),
            'country' => 'Germany',
            'level' => 'master',
            'covers_tuition' => true,
            'source_url' => 'https://example.org/'.fake()->slug(),
            'last_verified_at' => today(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => Scholarship::STATUS_APPROVED]);
    }
}
