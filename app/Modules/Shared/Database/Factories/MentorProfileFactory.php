<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Database\Factories;

use App\Modules\Shared\Models\MentorProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MentorProfile>
 */
class MentorProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->mentor(),
            'academic_title' => fake()->randomElement(['S.T', 'S.Si', 'S.Psi', 'S.Tr.T', 'S.I.Kom']),
            'headline' => 'Praktisi K3 '.fake()->numberBetween(5, 20).' tahun',
            'bio' => fake()->paragraph(),
            'expertise' => fake()->randomElements(
                ['K3 Umum', 'K3 Migas', 'Scaffolding', 'Alat Berat', 'Fire Safety', 'K3 Listrik'],
                fake()->numberBetween(1, 3),
            ),
            'certifications' => [],
            'is_assessor' => false,
            'is_published' => true,
        ];
    }

    public function assessor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_assessor' => true,
            'assessor_license_number' => 'MET.'.fake()->numerify('###.#####.####'),
        ]);
    }
}
