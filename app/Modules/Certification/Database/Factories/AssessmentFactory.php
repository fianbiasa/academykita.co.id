<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Database\Factories;

use App\Modules\Certification\Enums\AssessmentMethod;
use App\Modules\Certification\Enums\AssessmentResult;
use App\Modules\Certification\Enums\AssessmentType;
use App\Modules\Certification\Models\Assessment;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'type' => AssessmentType::Asesmen,
            'method' => AssessmentMethod::TatapMuka,
            'result' => AssessmentResult::Pending,
        ];
    }

    public function competent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'result' => AssessmentResult::Kompeten,
            'conducted_at' => now(),
            'score' => 85,
            'recommended_at' => now(),
        ]);
    }

    public function notCompetent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'result' => AssessmentResult::BelumKompeten,
            'conducted_at' => now(),
            'score' => 55,
        ]);
    }
}
