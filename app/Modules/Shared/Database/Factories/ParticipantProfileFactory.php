<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Database\Factories;

use App\Modules\Shared\Enums\Gender;
use App\Modules\Shared\Enums\LastEducation;
use App\Modules\Shared\Models\ParticipantProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParticipantProfile>
 */
class ParticipantProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->participant(),
            'nik' => fake()->numerify('################'),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-45 years', '-18 years'),
            'gender' => fake()->randomElement(Gender::cases()),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'province' => 'Daerah Istimewa Yogyakarta',
            'postal_code' => fake()->postcode(),
            'last_education' => fake()->randomElement(LastEducation::cases()),
            'company_name' => fake()->company(),
            'job_title' => fake()->jobTitle(),
            'work_experience_years' => fake()->numberBetween(1, 20),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->e164PhoneNumber(),
        ];
    }
}
