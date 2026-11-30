<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Database\Factories;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliateReferral;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AffiliateCommission>
 */
class AffiliateCommissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $affiliate = Affiliate::factory();

        return [
            'affiliate_id' => $affiliate,
            'affiliate_referral_id' => AffiliateReferral::factory()->for($affiliate),
            'base_amount' => 5_000_000,
            'rate' => 10,
            'amount' => 500_000,
            'status' => CommissionStatus::Pending,
            'matures_at' => now()->addDays(14),
        ];
    }

    public function matured(): static
    {
        return $this->state([
            'status' => CommissionStatus::Matured,
            'matures_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => CommissionStatus::Cancelled,
            'cancelled_reason' => 'Pendaftaran dibatalkan',
        ]);
    }
}
