<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Jobs\ExpireStalePayments;
use App\Modules\Billing\Jobs\SendPaymentDueReminders;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pekerjaan terjadwal modul Billing.
 */
class ScheduledBillingJobsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function payment(array $attributes = []): Payment
    {
        return Payment::factory()->create(array_merge([
            'user_id' => User::factory()->participant()->create()->id,
            'status' => PaymentStatus::Pending,
        ], $attributes));
    }

    // --- Penutupan tagihan basi ------------------------------------------

    #[Test]
    public function tagihan_yang_lewat_batas_waktu_ditutup(): void
    {
        $payment = $this->payment(['expires_at' => now()->subHour()]);

        $this->assertSame(1, (new ExpireStalePayments)->handle());
        $this->assertSame(PaymentStatus::Expired, $payment->fresh()?->status);
    }

    #[Test]
    public function tagihan_yang_belum_lewat_tidak_disentuh(): void
    {
        $payment = $this->payment(['expires_at' => now()->addDay()]);

        $this->assertSame(0, (new ExpireStalePayments)->handle());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()?->status);
    }

    #[Test]
    public function tagihan_tanpa_batas_waktu_tidak_pernah_kedaluwarsa(): void
    {
        $payment = $this->payment(['expires_at' => null]);

        (new ExpireStalePayments)->handle();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()?->status);
    }

    /**
     * Peserta sudah mentransfer dan menunggu staf. Menutup tagihannya berarti
     * menghukum peserta atas keterlambatan kami sendiri.
     */
    #[Test]
    public function tagihan_yang_menunggu_verifikasi_tidak_ditutup(): void
    {
        $payment = $this->payment([
            'status' => PaymentStatus::AwaitingVerification,
            'expires_at' => now()->subDay(),
        ]);

        $this->assertSame(0, (new ExpireStalePayments)->handle());
        $this->assertSame(PaymentStatus::AwaitingVerification, $payment->fresh()?->status);
    }

    #[Test]
    public function tagihan_yang_sudah_lunas_tidak_ditutup(): void
    {
        $payment = $this->payment([
            'status' => PaymentStatus::Paid,
            'expires_at' => now()->subDay(),
        ]);

        (new ExpireStalePayments)->handle();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()?->status);
    }

    // --- Pengingat jatuh tempo -------------------------------------------

    private function reminders(): int
    {
        return (new SendPaymentDueReminders)->handle(app(OperationalMail::class));
    }

    #[Test]
    public function tagihan_yang_mendekati_jatuh_tempo_diingatkan(): void
    {
        $payment = $this->payment(['expires_at' => now()->addHours(6)]);

        $this->assertSame(1, $this->reminders());
        $this->assertNotNull($payment->fresh()?->reminder_sent_at);
    }

    #[Test]
    public function pengingat_hanya_dikirim_sekali_per_tagihan(): void
    {
        $this->payment(['expires_at' => now()->addHours(6)]);

        $this->assertSame(1, $this->reminders());

        // Penjadwal berdetak lagi di rentang yang sama.
        $this->assertSame(0, $this->reminders());
    }

    #[Test]
    public function tagihan_yang_masih_jauh_belum_diingatkan(): void
    {
        $payment = $this->payment(['expires_at' => now()->addDays(5)]);

        $this->assertSame(0, $this->reminders());
        $this->assertNull($payment->fresh()?->reminder_sent_at);
    }

    /**
     * Tagihan yang sudah lewat tidak perlu diingatkan — yang dibutuhkan
     * peserta adalah tagihan baru, bukan pengingat untuk yang sudah mati.
     */
    #[Test]
    public function tagihan_yang_sudah_lewat_tidak_diingatkan(): void
    {
        $this->payment(['expires_at' => now()->subHour()]);

        $this->assertSame(0, $this->reminders());
    }

    #[Test]
    public function tagihan_yang_sudah_lunas_tidak_diingatkan(): void
    {
        $this->payment([
            'status' => PaymentStatus::Paid,
            'expires_at' => now()->addHours(6),
        ]);

        $this->assertSame(0, $this->reminders());
    }
}
