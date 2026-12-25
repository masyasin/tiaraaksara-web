<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Album;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Album uji. `slug` sengaja tidak diisi agar model yang membuatnya.
 *
 * @extends Factory<Album>
 */
class AlbumFactory extends Factory
{
    protected $model = Album::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'title' => rtrim(fake()->unique()->sentence(3), '.'),
            'description' => fake()->sentence(10),
            'category' => 'lainnya',
            'event_date' => null,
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
