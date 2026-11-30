<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifikasi bukti transfer manual.
 *
 * Satu tagihan dapat punya beberapa bukti — peserta yang salah unggah
 * lazim mengunggah lagi tanpa menghapus yang pertama. Staf lalu meninjau
 * keduanya, dan urutan peninjauannya tidak dijamin.
 */
class VerifikasiManualTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Payment, 1: PaymentProof, 2: PaymentProof}
     */
    private function paymentWithTwoProofs(): array
    {
        $payment = Payment::factory()->create([
            'status' => PaymentStatus::AwaitingVerification,
        ]);

        return [
            $payment,
            PaymentProof::factory()->create(['payment_id' => $payment->id]),
            PaymentProof::factory()->create(['payment_id' => $payment->id]),
        ];
    }

    /**
     * Inti berkas ini: tagihan yang sudah lunas tidak boleh mundur.
     *
     * Menolak bukti yang salah adalah tindakan wajar, dan dulu tindakan
     * itu mengembalikan tagihan lunas ke "menunggu pembayaran" —
     * memunculkannya lagi di dasbor peserta dan di antrean pengingat.
     * Peserta yang sudah membayar ditagih ulang, dan bisa membayar dua
     * kali.
     */
    #[Test]
    public function menolak_bukti_lain_tidak_membatalkan_pelunasan(): void
    {
        [$payment, $buktiSalah, $buktiBenar] = $this->paymentWithTwoProofs();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('admin.payments.approve', $buktiBenar))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);

        $this->actingAs($staff)
            ->post(route('admin.payments.reject', $buktiSalah), [
                'reason' => 'Transfer ke rekening yang bukan milik kami.',
            ]);

        $this->assertSame(
            PaymentStatus::Paid,
            $payment->refresh()->status,
            'Tagihan yang sudah lunas tidak boleh kembali menunggu pembayaran.',
        );
        $this->assertNotNull($payment->paid_at);
    }

    /**
     * Penolakan pada tagihan yang belum lunas tetap harus membuka jalan
     * bagi peserta mengunggah bukti yang benar.
     */
    #[Test]
    public function menolak_bukti_pada_tagihan_belum_lunas_membukanya_kembali(): void
    {
        [$payment, $bukti] = $this->paymentWithTwoProofs();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.payments.reject', $bukti), [
                'reason' => 'Nominalnya tidak sesuai tagihan.',
            ])->assertRedirect();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    /**
     * PaymentSucceeded memicu pelaporan konversi dan pelunasan invoice
     * eksternal; keduanya tidak idempoten, sehingga pemancaran kedua
     * mencatat pendapatan dua kali.
     */
    #[Test]
    public function pelunasan_hanya_dipancarkan_sekali_per_tagihan(): void
    {
        Event::fake([PaymentSucceeded::class]);

        [$payment, $pertama, $kedua] = $this->paymentWithTwoProofs();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('admin.payments.approve', $pertama));
        $this->actingAs($staff)->post(route('admin.payments.approve', $kedua));

        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    }

    #[Test]
    public function bukti_kedua_pada_tagihan_lunas_ditandai_selesai_tanpa_melunasi_ulang(): void
    {
        [$payment, $pertama, $kedua] = $this->paymentWithTwoProofs();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('admin.payments.approve', $pertama));
        $paidAt = $payment->refresh()->paid_at;

        $this->travel(5)->minutes();

        $this->actingAs($staff)->post(route('admin.payments.approve', $kedua));

        $this->assertSame(ReviewStatus::Approved, $kedua->refresh()->status);
        $this->assertTrue(
            $paidAt->equalTo($payment->refresh()->paid_at),
            'Waktu pelunasan yang pertama tidak boleh tertimpa.',
        );
    }
}
