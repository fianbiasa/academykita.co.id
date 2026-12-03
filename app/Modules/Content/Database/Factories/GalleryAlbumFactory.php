<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Models\GalleryAlbum;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GalleryAlbum>
 */
class GalleryAlbumFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Pelatihan '.fake()->unique()->words(3, true);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999999),
            'description' => fake()->paragraph(3),
            'held_on' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'location' => fake()->city(),
            'is_published' => true,
            'sort_order' => 0,
        ];
    }

    public function draft(): self
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }
}
