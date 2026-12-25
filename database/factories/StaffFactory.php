<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Staff;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    protected $model = Staff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'position' => 'Guru',
            'is_leader' => false,
            'status' => 'draft',
            'sort_order' => 0,
            'lock_version' => 1,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published']);
    }

    public function leader(): static
    {
        return $this->state(fn (): array => ['is_leader' => true, 'position' => 'Kepala sekolah']);
    }

    public function forUnits(Unit ...$units): static
    {
        return $this->afterCreating(function (Staff $staff) use ($units): void {
            $staff->units()->attach(array_map(
                static fn (Unit $unit): int => (int) $unit->getKey(),
                $units,
            ));
        });
    }
}
