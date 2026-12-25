<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Halaman uji. `slug` sengaja tidak diisi agar model yang membuatnya.
 *
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->unique()->sentence(3), '.'),
            'lead' => fake()->sentence(10),
            'body_html' => '<p>'.fake()->paragraph().'</p>',
            'is_system' => false,
            'status' => 'draft',
            'sort_order' => 0,
            'lock_version' => 1,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published']);
    }

    public function system(): static
    {
        return $this->state(fn (): array => ['is_system' => true]);
    }
}
