<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Event;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'title' => rtrim(fake()->unique()->sentence(4), '.'),
            'description' => fake()->sentence(10),
            'starts_on' => '2027-01-15',
            'ends_on' => null,
            'location' => 'Aula',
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
