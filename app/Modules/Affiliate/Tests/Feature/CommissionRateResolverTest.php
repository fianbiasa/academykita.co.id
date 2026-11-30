<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommissionRate;
use App\Modules\Affiliate\Services\CommissionRateResolver;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Urutan empat lapis tarif komisi.
 *
 * Satu lapis yang salah urut berarti afiliat dibayar dengan angka yang
 * tidak pernah disepakati — ke atas maupun ke bawah. Tiap lapis diuji
 * sendiri DAN diuji menimpa lapis di bawahnya.
 */
class CommissionRateResolverTest extends TestCase
{
    use RefreshDatabase;

    private CommissionRateResolver $resolver;

    private Affiliate $affiliate;

    private TrainingScheme $scheme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        $this->resolver = app(CommissionRateResolver::class);
        $this->affiliate = Affiliate::factory()->create();
        $this->scheme = TrainingScheme::factory()->create();
    }

    #[Test]
    public function tanpa_tarif_khusus_memakai_tarif_global(): void
    {
        $this->assertSame('10.00', $this->resolver->resolve($this->affiliate, $this->scheme));
    }

    #[Test]
    public function tarif_per_item_menimpa_tarif_global(): void
    {
        AffiliateCommissionRate::factory()->create([
            'affiliate_id' => null,
            'commissionable_type' => $this->scheme->getMorphClass(),
            'commissionable_id' => $this->scheme->id,
            'rate' => 12.5,
        ]);

        $this->assertSame('12.50', $this->resolver->resolve($this->affiliate, $this->scheme));
    }

    #[Test]
    public function tarif_khusus_afiliat_menimpa_tarif_per_item(): void
    {
        AffiliateCommissionRate::factory()->create([
            'affiliate_id' => null,
            'commissionable_type' => $this->scheme->getMorphClass(),
            'commissionable_id' => $this->scheme->id,
            'rate' => 12.5,
        ]);

        $this->affiliate->update(['commission_rate' => 15]);

        $this->assertSame('15.00', $this->resolver->resolve($this->affiliate->refresh(), $this->scheme));
    }

    /**
     * Lapis paling khusus: tarif seorang afiliat untuk satu skema saja.
     * Inilah yang dipakai saat tarif dinegosiasi per program.
     */
    #[Test]
    public function tarif_afiliat_per_item_menimpa_segalanya(): void
    {
        AffiliateCommissionRate::factory()->create([
            'affiliate_id' => null,
            'commissionable_type' => $this->scheme->getMorphClass(),
            'commissionable_id' => $this->scheme->id,
            'rate' => 12.5,
        ]);

        $this->affiliate->update(['commission_rate' => 15]);

        AffiliateCommissionRate::factory()->create([
            'affiliate_id' => $this->affiliate->id,
            'commissionable_type' => $this->scheme->getMorphClass(),
            'commissionable_id' => $this->scheme->id,
            'rate' => 18,
        ]);

        $this->assertSame('18.00', $this->resolver->resolve($this->affiliate->refresh(), $this->scheme));
    }

    /**
     * Tarif khusus satu afiliat tidak boleh bocor ke afiliat lain.
     */
    #[Test]
    public function tarif_khusus_hanya_berlaku_bagi_pemiliknya(): void
    {
        AffiliateCommissionRate::factory()->create([
            'affiliate_id' => $this->affiliate->id,
            'commissionable_type' => $this->scheme->getMorphClass(),
            'commissionable_id' => $this->scheme->id,
            'rate' => 18,
        ]);

        $lain = Affiliate::factory()->create();

        $this->assertSame('10.00', $this->resolver->resolve($lain, $this->scheme));
    }

    /**
     * Tarif per skema tidak boleh terbawa ke skema lain.
     */
    #[Test]
    public function tarif_per_item_tidak_bocor_ke_item_lain(): void
    {
        AffiliateCommissionRate::factory()->create([
            'affiliate_id' => null,
            'commissionable_type' => $this->scheme->getMorphClass(),
            'commissionable_id' => $this->scheme->id,
            'rate' => 12.5,
        ]);

        $skemaLain = TrainingScheme::factory()->create();

        $this->assertSame('10.00', $this->resolver->resolve($this->affiliate, $skemaLain));
    }

    /**
     * Transaksi tanpa item yang dikenali — misalnya pembayaran yang
     * payable-nya belum punya padanan katalog — tetap harus menghasilkan
     * angka, bukan galat.
     */
    #[Test]
    public function tanpa_item_jatuh_ke_tarif_afiliat_lalu_global(): void
    {
        $this->assertSame('10.00', $this->resolver->resolve($this->affiliate, null));

        $this->affiliate->update(['commission_rate' => 15]);

        $this->assertSame('15.00', $this->resolver->resolve($this->affiliate->refresh(), null));
    }

    /**
     * Tarif global diketik manusia di halaman pengaturan. Angka negatif
     * akan melahirkan komisi negatif yang memakan saldo afiliat lain saat
     * dijumlahkan; di atas 100 membuat KITA membayar lebih besar daripada
     * harga pelatihannya.
     */
    #[Test]
    public function tarif_global_dijepit_nol_sampai_seratus(): void
    {
        setting()->set('affiliate.commission_rate', '-5');
        $this->assertSame('0.00', $this->resolver->global());

        setting()->set('affiliate.commission_rate', '250');
        $this->assertSame('100.00', $this->resolver->global());
    }
}
