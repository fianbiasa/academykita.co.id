<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\CertificationBody;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CertificationBody>
 */
class CertificationBodyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'LSP '.Str::title(fake()->unique()->word());

        return [
            'name' => $name,
            'name_en' => $name,
            'slug' => Str::slug($name),
            'sort_order' => 0,
        ];
    }

    /**
     * Keempat lembaga bawaan, dipakai tes yang bergantung pada slug tetap.
     */
    public function bnsp(): static
    {
        return $this->state([
            'name' => 'BNSP',
            'name_en' => 'BNSP (National Certification Agency)',
            'slug' => 'bnsp',
        ]);
    }
}
