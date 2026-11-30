<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Enums\AffiliateStatus;
use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliateReferral;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Daur hidup komisi: lahir, matang, batal.
 *
 * Yang diuji di sini menyangkut uang, jadi yang dijaga bukan hanya
 * "komisinya ada" melainkan angkanya, tanggal matangnya, dan — yang
 * paling mudah terlewat — bahwa ia TIDAK lahir dua kali ketika webhook
 * pembayaran tiba berulang.
 */
class CommissionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * Pendaftaran berbayar yang sudah dirujuk dan sudah lunas.
     */
    private function referredEnrollment(?Affiliate $affiliate = null, float $amount = 5_000_000): Enrollment
    {
        $affiliate ??= Affiliate::factory()->create();
        $enrollment = Enrollment::factory()->create();

        AffiliateReferral::factory()->create([
            'affiliate_id' => $affiliate->id,
            'referrable_type' => $enrollment->getMorphClass(),
            'referrable_id' => $enrollment->id,
        ]);

        Payment::factory()->forPayable($enrollment)->paid()->create([
            'amount' => $amount,
            'fee_amount' => 0,
            'total_amount' => $amount,
        ]);

        return $enrollment;
    }

    #[Test]
    public function komisi_lahir_saat_pendaftaran_diverifikasi(): void
    {
        $enrollment = $this->referredEnrollment();

        EnrollmentVerified::dispatch($enrollment);

        $commission = AffiliateCommission::sole();

        $this->assertSame('10.00', $commission->rate);
        $this->assertSame('5000000.00', $commission->base_amount);
        $this->assertSame('500000.00', $commission->amount);
        $this->assertSame(CommissionStatus::Pending, $commission->status);
    }

    /**
     * Masa tahan diambil dari pengaturan, bukan ditulis di kode.
     */
    #[Test]
    public function tanggal_matang_mengikuti_masa_tahan_di_pengaturan(): void
    {
        $this->freezeTime();
        setting()->set('affiliate.hold_days', '21');

        EnrollmentVerified::dispatch($this->referredEnrollment());

        /*
         * Dibandingkan sampai detik, bukan dengan equalTo(). Kolomnya
         * bertipe timestamp sehingga mikrodetik dari freezeTime() hilang
         * saat disimpan — perbandingan objek penuh akan selalu gagal
         * karena alasan yang tidak ada hubungannya dengan masa tahan.
         */
        $this->assertSame(
            now()->addDays(21)->toDateTimeString(),
            AffiliateCommission::sole()->matures_at->toDateTimeString(),
        );
    }

    /**
     * Dasar perhitungannya uang yang BENAR-BENAR dibayar, bukan harga
     * daftar skemanya. Harga kesepakatan sering berbeda, dan membayar
     * komisi atas harga daftar berarti membayar atas uang yang tidak
     * pernah masuk.
     */
    #[Test]
    public function dasar_komisi_adalah_jumlah_yang_dibayar(): void
    {
        EnrollmentVerified::dispatch($this->referredEnrollment(amount: 3_200_000));

        $this->assertSame('320000.00', AffiliateCommission::sole()->amount);
    }

    #[Test]
    public function pendaftaran_tanpa_rujukan_tidak_melahirkan_komisi(): void
    {
        $enrollment = Enrollment::factory()->create();
        Payment::factory()->forPayable($enrollment)->paid()->create();

        EnrollmentVerified::dispatch($enrollment);

        $this->assertDatabaseCount('affiliate_commissions', 0);
    }

    #[Test]
    public function pendaftaran_yang_belum_lunas_tidak_melahirkan_komisi(): void
    {
        $affiliate = Affiliate::factory()->create();
        $enrollment = Enrollment::factory()->create();

        AffiliateReferral::factory()->create([
            'affiliate_id' => $affiliate->id,
            'referrable_type' => $enrollment->getMorphClass(),
            'referrable_id' => $enrollment->id,
        ]);

        EnrollmentVerified::dispatch($enrollment);

        $this->assertDatabaseCount('affiliate_commissions', 0);
    }

    /**
     * Webhook Duitku dapat tiba dua kali untuk tagihan yang sama, dan
     * pendengar event ikut terpanggil dua kali. Satu pendaftaran tetap
     * satu komisi.
     */
    #[Test]
    public function komisi_tidak_lahir_dua_kali(): void
    {
        $enrollment = $this->referredEnrollment();

        EnrollmentVerified::dispatch($enrollment);
        EnrollmentVerified::dispatch($enrollment);

        $this->assertDatabaseCount('affiliate_commissions', 1);
    }

    /**
     * Celah waktu antara merujuk dan memverifikasi.
     *
     * Afiliat bisa aktif saat pengunjung mengklik tautannya, lalu
     * ditangguhkan sebelum berkas pesertanya diverifikasi berminggu-minggu
     * kemudian. Penangguhan harus menghentikan komisi yang BELUM lahir,
     * bukan hanya menghentikan rujukan baru — kalau tidak, menangguhkan
     * afiliat yang ketahuan curang tidak menghentikan pembayarannya.
     */
    #[Test]
    public function afiliat_yang_ditangguhkan_setelah_merujuk_tidak_dapat_komisi(): void
    {
        $affiliate = Affiliate::factory()->create();
        $enrollment = $this->referredEnrollment($affiliate);

        $affiliate->update(['status' => AffiliateStatus::Suspended]);

        EnrollmentVerified::dispatch($enrollment);

        $this->assertDatabaseCount('affiliate_commissions', 0);
    }

    // --- Pembatalan -----------------------------------------------------

    #[Test]
    public function komisi_dalam_masa_tahan_gugur_saat_pendaftaran_dibatalkan(): void
    {
        $enrollment = $this->referredEnrollment();
        EnrollmentVerified::dispatch($enrollment);

        $enrollment->update(['status' => EnrollmentStatus::Cancelled]);

        $commission = AffiliateCommission::sole();
        $this->assertSame(CommissionStatus::Cancelled, $commission->status);
        $this->assertNotNull($commission->cancelled_reason);
    }

    #[Test]
    public function komisi_dalam_masa_tahan_gugur_saat_dana_dikembalikan(): void
    {
        $enrollment = $this->referredEnrollment();
        EnrollmentVerified::dispatch($enrollment);

        $enrollment->update(['status' => EnrollmentStatus::Refunded]);

        $this->assertSame(CommissionStatus::Cancelled, AffiliateCommission::sole()->status);
    }

    /**
     * Inilah batas masa tahan. Setelah matang, uangnya sudah dinyatakan
     * menjadi hak afiliat — mungkin malah sudah ditransfer. Menariknya
     * kembali harus menjadi keputusan manusia yang tercatat, bukan
     * konsekuensi diam-diam dari perubahan status di modul lain.
     */
    #[Test]
    public function komisi_yang_sudah_matang_tidak_gugur_otomatis(): void
    {
        $enrollment = $this->referredEnrollment();
        EnrollmentVerified::dispatch($enrollment);

        AffiliateCommission::sole()->update(['status' => CommissionStatus::Matured]);

        $enrollment->update(['status' => EnrollmentStatus::Refunded]);

        $this->assertSame(CommissionStatus::Matured, AffiliateCommission::sole()->status);
    }

    #[Test]
    public function komisi_gugur_saat_pembayarannya_dikembalikan(): void
    {
        $enrollment = $this->referredEnrollment();
        EnrollmentVerified::dispatch($enrollment);

        $payment = Payment::sole();
        $payment->update(['status' => PaymentStatus::Refunded]);

        $this->assertSame(CommissionStatus::Cancelled, AffiliateCommission::sole()->status);
    }

    // --- Pematangan -----------------------------------------------------

    #[Test]
    public function perintah_mematangkan_komisi_yang_jatuh_tempo(): void
    {
        $enrollment = $this->referredEnrollment();
        EnrollmentVerified::dispatch($enrollment);

        AffiliateCommission::sole()->update(['matures_at' => now()->subDay()]);

        $this->artisan('affiliate:mature-commissions')->assertSuccessful();

        $this->assertSame(CommissionStatus::Matured, AffiliateCommission::sole()->status);
    }

    #[Test]
    public function komisi_yang_belum_jatuh_tempo_dibiarkan(): void
    {
        EnrollmentVerified::dispatch($this->referredEnrollment());

        $this->artisan('affiliate:mature-commissions')->assertSuccessful();

        $this->assertSame(CommissionStatus::Pending, AffiliateCommission::sole()->status);
    }

    #[Test]
    public function mode_uji_tidak_mengubah_status(): void
    {
        EnrollmentVerified::dispatch($this->referredEnrollment());
        AffiliateCommission::sole()->update(['matures_at' => now()->subDay()]);

        $this->artisan('affiliate:mature-commissions', ['--dry-run' => true])
            ->expectsOutputToContain('AKAN dimatangkan')
            ->assertSuccessful();

        $this->assertSame(CommissionStatus::Pending, AffiliateCommission::sole()->status);
    }

    /**
     * Komisi yang sudah gugur tidak boleh ikut matang hanya karena
     * tanggalnya lewat.
     */
    #[Test]
    public function komisi_yang_gugur_tidak_ikut_matang(): void
    {
        $enrollment = $this->referredEnrollment();
        EnrollmentVerified::dispatch($enrollment);
        $enrollment->update(['status' => EnrollmentStatus::Cancelled]);

        AffiliateCommission::sole()->update(['matures_at' => now()->subDay()]);

        $this->artisan('affiliate:mature-commissions')->assertSuccessful();

        $this->assertSame(CommissionStatus::Cancelled, AffiliateCommission::sole()->status);
    }

    /**
     * Saldo yang dapat ditarik hanya komisi matang yang belum terikat
     * pengajuan pencairan.
     */
    #[Test]
    public function saldo_hanya_menghitung_komisi_matang(): void
    {
        $affiliate = Affiliate::factory()->create();

        AffiliateCommission::factory()->for($affiliate)->create(['amount' => 100_000]);
        AffiliateCommission::factory()->for($affiliate)->matured()->create(['amount' => 250_000]);
        AffiliateCommission::factory()->for($affiliate)->cancelled()->create(['amount' => 900_000]);

        $this->assertSame(250_000.0, (float) $affiliate->withdrawableBalance());
    }

    #[Test]
    public function pembayaran_acara_berbayar_melahirkan_komisi(): void
    {
        $affiliate = Affiliate::factory()->create();
        $registration = EventRegistration::factory()->create();

        AffiliateReferral::factory()->create([
            'affiliate_id' => $affiliate->id,
            'referrable_type' => $registration->getMorphClass(),
            'referrable_id' => $registration->id,
        ]);

        $payment = Payment::factory()->forPayable($registration)->paid()->create([
            'amount' => 400_000, 'fee_amount' => 0, 'total_amount' => 400_000,
        ]);

        PaymentSucceeded::dispatch($payment);

        $this->assertSame('40000.00', AffiliateCommission::sole()->amount);
    }
}
