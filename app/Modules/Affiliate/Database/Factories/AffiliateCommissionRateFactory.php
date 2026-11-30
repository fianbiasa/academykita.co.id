<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Database\Factories;

use App\Modules\Affiliate\Models\AffiliateCommissionRate;
use App\Modules\Catalog\Models\TrainingScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AffiliateCommissionRate>
 */
class AffiliateCommissionRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'affiliate_id' => null,
            'commissionable_type' => (new TrainingScheme)->getMorphClass(),
            'commissionable_id' => TrainingScheme::factory(),
            'rate' => 12.5,
        ];
    }
}
