<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Http\Middleware\CaptureReferral;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateReferral;
use App\Modules\Affiliate\Services\ReferralAttributor;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penangkapan dan penetapan rujukan.
 *
 * Dua lapis yang diuji terpisah: middleware yang menaruh kode di
 * peramban, dan penetapan yang membaca kode itu saat transaksi lahir.
 * Keduanya bisa rusak sendiri-sendiri.
 */
class ReferralAttributionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function attributorWithCookie(?string $code): ReferralAttributor
    {
        $request = Request::create('/pelatihan');

        if ($code !== null) {
            $request->cookies->set(CaptureReferral::COOKIE, $code);
        }

        return new ReferralAttributor($request);
    }

    // --- Middleware -----------------------------------------------------

    #[Test]
    public function kode_sah_disimpan_di_peramban(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->get('/?ref='.$affiliate->code)
            ->assertOk()
            ->assertCookie(CaptureReferral::COOKIE, $affiliate->code);
    }

    /**
     * Kode diperiksa ke basis data lebih dulu. Tanpa itu, siapa pun dapat
     * menitipkan string apa saja ke dalam cookie pengunjung lain lewat
     * tautan yang dibagikan.
     */
    #[Test]
    public function kode_asing_tidak_disimpan(): void
    {
        $this->get('/?ref=BUKANKODE')
            ->assertOk()
            ->assertCookieMissing(CaptureReferral::COOKIE);
    }

    #[Test]
    public function kode_milik_afiliat_tertangguh_tidak_disimpan(): void
    {
        $affiliate = Affiliate::factory()->suspended()->create();

        $this->get('/?ref='.$affiliate->code)
            ->assertOk()
            ->assertCookieMissing(CaptureReferral::COOKIE);
    }

    /**
     * Last-click: tautan terakhir yang diklik menimpa yang sebelumnya.
     */
    #[Test]
    public function klik_terakhir_menimpa_klik_sebelumnya(): void
    {
        $pertama = Affiliate::factory()->create();
        $kedua = Affiliate::factory()->create();

        $this->get('/?ref='.$pertama->code);

        $this->get('/?ref='.$kedua->code)
            ->assertCookie(CaptureReferral::COOKIE, $kedua->code);
    }

    // --- Penetapan ------------------------------------------------------

    #[Test]
    public function transaksi_ditautkan_ke_afiliat_pemilik_kode(): void
    {
        $affiliate = Affiliate::factory()->create();
        $enrollment = Enrollment::factory()->create();

        $referral = $this->attributorWithCookie($affiliate->code)->attribute($enrollment);

        $this->assertNotNull($referral);
        $this->assertSame($affiliate->id, $referral->affiliate_id);
        $this->assertDatabaseCount('affiliate_referrals', 1);
    }

    #[Test]
    public function tanpa_kode_tidak_ada_rujukan(): void
    {
        $this->attributorWithCookie(null)->attribute(Enrollment::factory()->create());

        $this->assertDatabaseCount('affiliate_referrals', 0);
    }

    /**
     * Pagar terpenting. Tanpa ini, afiliat cukup membuka tautannya
     * sendiri lalu mendaftar untuk memotong harga pelatihannya sebesar
     * komisi — diskon tersembunyi tanpa persetujuan siapa pun.
     */
    #[Test]
    public function rujukan_diri_sendiri_ditolak(): void
    {
        $user = User::factory()->participant()->create();
        $affiliate = Affiliate::factory()->create(['user_id' => $user->id]);
        $enrollment = Enrollment::factory()->create(['user_id' => $user->id]);

        $this->assertNull(
            $this->attributorWithCookie($affiliate->code)->attribute($enrollment),
        );
        $this->assertDatabaseCount('affiliate_referrals', 0);
    }

    #[Test]
    public function afiliat_tertangguh_tidak_mendapat_rujukan_baru(): void
    {
        $affiliate = Affiliate::factory()->suspended()->create();

        $this->assertNull(
            $this->attributorWithCookie($affiliate->code)->attribute(Enrollment::factory()->create()),
        );
    }

    /**
     * Satu transaksi hanya boleh dimiliki satu afiliat. Pemanggilan ulang
     * tidak boleh melahirkan baris kedua — maupun melempar galat ke
     * tengah alur pendaftaran peserta.
     */
    #[Test]
    public function satu_transaksi_hanya_punya_satu_rujukan(): void
    {
        $pertama = Affiliate::factory()->create();
        $kedua = Affiliate::factory()->create();
        $enrollment = Enrollment::factory()->create();

        $this->attributorWithCookie($pertama->code)->attribute($enrollment);
        $this->attributorWithCookie($kedua->code)->attribute($enrollment);

        $this->assertDatabaseCount('affiliate_referrals', 1);
        $this->assertSame($pertama->id, AffiliateReferral::sole()->affiliate_id);
    }
}
