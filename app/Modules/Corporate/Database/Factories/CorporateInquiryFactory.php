<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Database\Factories;

use App\Modules\Corporate\Enums\InquiryStatus;
use App\Modules\Corporate\Models\CorporateInquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorporateInquiry>
 */
class CorporateInquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_name' => fake()->company(),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->e164PhoneNumber(),
            'contact_position' => 'HSE Officer',
            'participant_count' => fake()->numberBetween(5, 40),
            'preferred_start_date' => fake()->dateTimeBetween('+2 weeks', '+4 months'),
            'message' => fake()->paragraph(),
            'status' => InquiryStatus::New,
        ];
    }
}
