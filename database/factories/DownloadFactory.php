<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Download;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Download>
 */
class DownloadFactory extends Factory
{
    protected $model = Download::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => null,
            'title' => 'Brosur '.fake()->unique()->numberBetween(1, 100000),
            'period_label' => '2027/2028',
            'url' => 'https://drive.google.com/file/d/'.fake()->uuid().'/view',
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
