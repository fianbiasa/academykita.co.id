<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Database\Factories;

use App\Modules\Affiliate\Enums\AffiliateStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Affiliate>
 */
class AffiliateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->participant(),
            'code' => Affiliate::generateCode(),
            'business_name' => fake()->company(),
            'commission_rate' => null,
            'status' => AffiliateStatus::Active,
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => fake()->numerify('#############'),
            'bank_account_holder' => fake()->name(),
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => AffiliateStatus::Suspended]);
    }

    public function withRate(float $rate): static
    {
        return $this->state(['commission_rate' => $rate]);
    }
}
