<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Services\CommissionRateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Pengaturan program afiliasi harus ada tanpa menjalankan penyemai.
 *
 * `deploy.sh` menjalankan `migrate --force` dan tidak menjalankan seeder
 * — dan itu memang benar, karena SettingSeeder memakai updateOrCreate
 * sehingga menjalankannya di produksi mengembalikan nama lembaga,
 * kontak, SEO, dan nomor rekening ke nilai bawaan.
 *
 * Tanpa penjagaan ini, pengaturan afiliasi yang hanya hidup di penyemai
 * akan absen di produksi, tarif global terbaca null, dan SELURUH komisi
 * lahir sebesar nol rupiah tanpa satu pun pesan galat.
 *
 * Tes ini sengaja TIDAK menyemai apa pun. Yang diperiksa adalah keadaan
 * basis data tepat setelah migrasi — persis keadaan produksi setelah
 * deploy.
 */
class AffiliateSettingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['affiliate.commission_rate'])]
    #[TestWith(['affiliate.hold_days'])]
    #[TestWith(['affiliate.cookie_days'])]
    #[TestWith(['affiliate.minimum_payout'])]
    #[TestWith(['affiliate.tax_rate'])]
    public function pengaturan_ada_tanpa_penyemai(string $key): void
    {
        $this->assertDatabaseHas('settings', ['key' => $key]);
        $this->assertNotNull(setting($key), "Pengaturan {$key} kosong setelah migrasi.");
    }

    /**
     * Akibat konkretnya bila pengaturan itu absen: komisi nol rupiah.
     */
    #[Test]
    public function tarif_global_terbaca_tanpa_penyemai(): void
    {
        $this->assertSame(
            '10.00',
            app(CommissionRateResolver::class)->resolve(Affiliate::factory()->create(), null),
        );
    }
}
