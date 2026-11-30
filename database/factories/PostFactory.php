<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Models\Post;
use App\Models\Unit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Berita uji. `slug` dan `public_id` sengaja tidak diisi agar model yang
 * mengisinya (BR-011).
 *
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->unique()->sentence(5), '.'),
            'excerpt' => fake()->sentence(12),
            'body_html' => '<p>'.fake()->paragraph().'</p>',
            'status' => PostStatus::Draft->value,
            'published_at' => null,
            'lock_version' => 1,
        ];
    }

    public function published(?CarbonInterface $at = null): static
    {
        return $this->state(fn (): array => [
            'status' => PostStatus::Published->value,
            'published_at' => $at ?? now()->subHour(),
        ]);
    }

    public function scheduledAt(CarbonInterface $at): static
    {
        return $this->state(fn (): array => [
            'status' => PostStatus::Scheduled->value,
            'published_at' => $at,
        ]);
    }

    public function forUnits(Unit ...$units): static
    {
        return $this->afterCreating(function (Post $post) use ($units): void {
            $post->units()->attach(array_map(
                static fn (Unit $unit): int => (int) $unit->getKey(),
                $units,
            ));
        });
    }
}
