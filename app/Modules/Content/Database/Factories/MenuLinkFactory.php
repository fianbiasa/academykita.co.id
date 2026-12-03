<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\MenuLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuLink>
 */
class MenuLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location' => MenuLocation::Primary,
            'label' => fake()->unique()->words(2, true),
            'url' => '/'.fake()->slug(),
            'is_system' => false,
            'is_published' => true,
            'sort_order' => 0,
        ];
    }

    public function bawaan(string $translationKey, string $routeName): self
    {
        return $this->state(fn (): array => [
            'translation_key' => $translationKey,
            'route_name' => $routeName,
            'label' => null,
            'url' => null,
            'is_system' => true,
        ]);
    }

    public function keHalaman(int $pageId): self
    {
        return $this->state(fn (): array => [
            'page_id' => $pageId,
            'url' => null,
        ]);
    }
}
