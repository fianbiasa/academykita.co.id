<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Database\Factories;

use App\Modules\Enrollment\Enums\EnrollmentSource;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = fake()->numberBetween(3_000_000, 9_000_000);

        return [
            'registration_number' => 'REG-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'batch_id' => Batch::factory(),
            'user_id' => User::factory()->participant(),
            'source' => EnrollmentSource::Public,
            'status' => EnrollmentStatus::PendingDocuments,
            'price' => $price,
            'discount_amount' => 0,
            'total_amount' => $price,
        ];
    }

    public function status(EnrollmentStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EnrollmentStatus::Verified,
            'verified_at' => now(),
        ]);
    }
}
