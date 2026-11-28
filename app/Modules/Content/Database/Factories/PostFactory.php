<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Enums\PublishStatus;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\PostCategory;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->sentence(6));

        return [
            'post_category_id' => PostCategory::factory(),
            'author_id' => User::factory()->staff(),
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(20),
            'content' => collect(range(1, 6))
                ->map(fn (): string => '<p>'.fake()->paragraph().'</p>')
                ->implode(''),
            'status' => PublishStatus::Published,
            'published_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'reading_minutes' => fake()->numberBetween(3, 12),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PublishStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PublishStatus::Published,
            'published_at' => now()->addWeek(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => ['is_featured' => true]);
    }
}
