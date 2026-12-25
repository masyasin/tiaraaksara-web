<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Announcement;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'type' => 'popup',
            'title' => rtrim(fake()->unique()->sentence(4), '.'),
            'body' => null,
            'link_label' => null,
            'link_url' => null,
            'starts_on' => null,
            'ends_on' => null,
            'is_active' => true,
            'status' => 'draft',
            'sort_order' => 0,
            'lock_version' => 1,
        ];
    }

    public function ticker(): static
    {
        return $this->state(fn (): array => ['type' => 'ticker']);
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
