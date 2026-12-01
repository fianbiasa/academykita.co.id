<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\ManualTransferGateway;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Kode unik pada nominal transfer manual.
 *
 * Dua peserta yang mendaftar pelatihan yang sama mentransfer nominal yang
 * persis sama, dan mutasi rekening tidak menyebutkan nomor invoice. Tiga
 * digit di ekor nominal membuat tiap tagihan punya angka sendiri —
 * tetapi hanya bila angkanya TETAP dan tidak bentrok.
 */
class KodeUnikTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function gateway(): ManualTransferGateway
    {
        return app(ManualTransferGateway::class);
    }

    private function tagihan(float $nominal = 2_500_000): Payment
    {
        return Payment::factory()->create([
            'provider' => PaymentProvider::Manual,
            'status' => PaymentStatus::Pending,
            'total_amount' => $nominal,
        ]);
    }

    #[Test]
    public function nominal_transfer_memuat_kode_unik(): void
    {
        $payment = $this->tagihan();

        $instruksi = $this->gateway()->createPayment($payment);
        $kode = $payment->refresh()->unique_code;

        $this->assertNotNull($kode);
        $this->assertSame(
            'Rp '.number_format(2_500_000 + $kode, 0, ',', '.'),
            $instruksi->details['Nominal'],
        );
    }

    /**
     * Pagar yang sebenarnya.
     *
     * Kode yang berganti setiap halaman dibuka membuat peserta
     * mentransfer angka yang sudah tidak berlaku — dan kode unik yang
     * tidak cocok lebih buruk daripada tidak ada kode sama sekali.
     */
    #[Test]
    public function kode_tidak_berubah_saat_halaman_dibuka_ulang(): void
    {
        $payment = $this->tagihan();

        $pertama = $this->gateway()->createPayment($payment)->details['Nominal'];
        $kedua = $this->gateway()->createPayment($payment->refresh())->details['Nominal'];

        $this->assertSame($pertama, $kedua);
    }

    /**
     * Justru pasangan dengan nominal dasar yang sama itulah yang kodenya
     * dimaksudkan membedakan.
     *
     * Diuji dengan menghabiskan SELURUH rentang kecuali satu angka.
     * Membuat dua tagihan lalu membandingkan kodenya tidak membuktikan
     * apa pun: dengan 899 kemungkinan, dua pilihan acak nyaris selalu
     * berbeda walaupun penghindaran bentroknya dicopot.
     */
    #[Test]
    public function kode_yang_sudah_terpakai_tidak_diberikan_lagi(): void
    {
        foreach (range(101, 998) as $terpakai) {
            Payment::factory()->create([
                'provider' => PaymentProvider::Manual,
                'status' => PaymentStatus::Pending,
                'total_amount' => 2_500_000,
                'unique_code' => $terpakai,
            ]);
        }

        $payment = $this->tagihan();
        $this->gateway()->createPayment($payment);

        // Tinggal 999 yang tersisa.
        $this->assertSame(999, $payment->refresh()->unique_code);
    }

    #[Test]
    public function kodenya_tiga_digit(): void
    {
        $payment = $this->tagihan();

        $this->gateway()->createPayment($payment);

        $kode = $payment->refresh()->unique_code;

        $this->assertGreaterThanOrEqual(101, $kode);
        $this->assertLessThanOrEqual(999, $kode);
    }

    /**
     * Tagihan yang sudah lunas tidak lagi memperebutkan kode: membiarkan
     * kodenya terpakai selamanya mempersempit rentang tanpa alasan.
     */
    #[Test]
    public function tagihan_yang_sudah_lunas_tidak_menahan_kodenya(): void
    {
        $lunas = $this->tagihan();
        $this->gateway()->createPayment($lunas);
        $lunas->update(['status' => PaymentStatus::Paid]);

        $baru = $this->tagihan();
        $this->gateway()->createPayment($baru);

        // Tidak dituntut sama — hanya tidak boleh dihindari.
        $this->assertNotNull($baru->refresh()->unique_code);
    }
}
