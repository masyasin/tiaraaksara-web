<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Faq;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    protected $model = Faq::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'question' => rtrim(fake()->unique()->sentence(6), '.').'?',
            'answer' => fake()->paragraph(),
            'status' => 'draft',
            'sort_order' => 0,
            'lock_version' => 1,
        ];
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (): array => ['unit_id' => $unit->getKey()]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published']);
    }
}
