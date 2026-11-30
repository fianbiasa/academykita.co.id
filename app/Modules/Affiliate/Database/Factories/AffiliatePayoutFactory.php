<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Database\Factories;

use App\Modules\Affiliate\Enums\PayoutStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliatePayout;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AffiliatePayout>
 */
class AffiliatePayoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'affiliate_id' => Affiliate::factory(),
            'reference' => 'CAIR-'.Str::upper(Str::random(10)),
            'gross_amount' => 1_000_000,
            'tax_amount' => 0,
            'net_amount' => 1_000_000,
            'status' => PayoutStatus::Requested,
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => fake()->numerify('#############'),
            'bank_account_holder' => fake()->name(),
            'requested_at' => now(),
        ];
    }
}
