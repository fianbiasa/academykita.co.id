<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Database\Factories;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateClick;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AffiliateClick>
 */
class AffiliateClickFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'affiliate_id' => Affiliate::factory(),
            'landing_path' => fake()->randomElement(['', 'pelatihan', 'kelas', 'acara']),
            'source' => fake()->randomElement(['whatsapp', 'instagram', 'langsung', 'google']),
            'device' => fake()->randomElement(['ponsel', 'desktop']),
            'visitor_hash' => hash('sha256', Str::random(16)),
        ];
    }
}
