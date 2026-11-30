<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TrainingScheme>
 */
class TrainingSchemeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Pelatihan '.fake()->unique()->word();

        return [
            'training_field_id' => TrainingField::factory(),
            'code' => Str::upper(fake()->unique()->bothify('???##')),
            'name' => $name,
            'slug' => Str::slug($name),
            'summary' => fake()->sentence(),
            'duration_days' => fake()->numberBetween(2, 12),
            'duration_hours' => fake()->numberBetween(16, 96),
            'delivery_modes' => [DeliveryMode::Offline->value],
            /*
             * Lembaga dipakai ulang bila sudah ada, dibuat bila belum.
             * Ditulis sebagai closure supaya baris pertamanya benar-benar
             * tersimpan sebelum skema kedua mencarinya — tanpa itu, tiga
             * skema sekaligus akan membuat tiga lembaga ber-slug sama dan
             * menabrak batasan unique.
             */
            'certification_body_id' => fn (): int => CertificationBody::query()->value('id')
                ?? CertificationBody::factory()->bnsp()->create()->id,
            'certificate_validity_months' => 36,
            'base_price' => fake()->numberBetween(2_500_000, 12_000_000),
            'is_featured' => false,
            'is_published' => true,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => ['is_featured' => true]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }
}
