<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Actions\CreatePayment;
use App\Modules\Billing\Actions\VerifyManualPayment;
use App\Modules\Billing\Jobs\ReportConversion;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\ConversionTracker;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Services\Kirim\KirimClient;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Pelaporan konversi ke kirim.id saat tagihan lunas.
 *
 * Sumber: https://panduan.kirim.id/email/laporan/pelacakan-konversi
 */
class ConversionReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function configureKirim(): void
    {
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));
    }

    private function fakeApi(): void
    {
        Http::fake([
            'api.kirim.id/v1/conversions' => Http::response(['status' => 'recorded'], 201),
            'api.kirim.id/*' => Http::response(['ok' => true]),
        ]);
    }

    private function paidPaymentFor(Enrollment $enrollment): Payment
    {
        $payment = app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $enrollment->total_amount,
        )['payment'];

        app(VerifyManualPayment::class)->approve(
            $this->proofFor($payment),
            User::factory()->staff()->create(),
        );

        return $payment->refresh();
    }

    #[Test]
    public function pelunasan_mengantre_pelaporan_konversi(): void
    {
        $enrollment = Enrollment::factory()->create();
        $payment = app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $enrollment->total_amount,
        )['payment'];
        $proof = $this->proofFor($payment);

        Queue::fake();

        app(VerifyManualPayment::class)->approve($proof, User::factory()->staff()->create());

        Queue::assertPushed(
            ReportConversion::class,
            fn (ReportConversion $job): bool => $this->jobPaymentId($job) === $payment->id,
        );
    }

    #[Test]
    public function konversi_dilaporkan_dengan_nominal_email_dan_nomor_invoice(): void
    {
        $this->configureKirim();
        $this->fakeApi();

        $enrollment = Enrollment::factory()->create(['total_amount' => 5_000_000]);
        $payment = $this->paidPaymentFor($enrollment);

        Http::assertSent(function ($request) use ($payment, $enrollment): bool {
            if (! str_ends_with($request->url(), '/conversions')) {
                return false;
            }

            return $request['amount'] === 5_000_000
                && $request['email'] === $enrollment->participant->email
                && $request['order_id'] === $payment->invoice_number;
        });
    }

    /**
     * Dokumentasi menolak tanggal di masa depan. Selisih jam antara server
     * kita dan kirim.id sudah cukup membuat permintaan ditolak, jadi waktu
     * kejadian memang tidak dikirim.
     */
    #[Test]
    public function waktu_kejadian_tidak_ikut_dikirim(): void
    {
        $this->configureKirim();
        $this->fakeApi();

        $this->paidPaymentFor(Enrollment::factory()->create());

        Http::assertSent(function ($request): bool {
            if (! str_ends_with($request->url(), '/conversions')) {
                return false;
            }

            return ! array_key_exists('occurred_at', $request->data());
        });
    }

    #[Test]
    public function tanpa_kunci_api_tidak_ada_permintaan_ke_layanan_luar(): void
    {
        Http::fake();

        $this->paidPaymentFor(Enrollment::factory()->create());

        Http::assertNothingSent();
    }

    /**
     * Pelunasan dapat dibatalkan sebelum job sempat berjalan. Konversi
     * tidak bisa ditarik kembali di kirim.id, jadi statusnya diperiksa
     * ulang saat job dijalankan, bukan hanya saat didaftarkan.
     */
    #[Test]
    public function tagihan_yang_belum_lunas_tidak_dilaporkan(): void
    {
        $this->configureKirim();

        $enrollment = Enrollment::factory()->create();
        $payment = app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $enrollment->total_amount,
        )['payment'];

        Http::fake();

        (new ReportConversion($payment->id))->handle(app(ConversionTracker::class));

        Http::assertNothingSent();
    }

    private function proofFor(Payment $payment): PaymentProof
    {
        return PaymentProof::create([
            'payment_id' => $payment->id,
            'sender_name' => 'Peserta Uji',
            'file_path' => 'proofs/uji.jpg',
            'original_name' => 'uji.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'status' => ReviewStatus::Pending,
        ]);
    }

    /**
     * Membaca paymentId dari job yang propertinya privat.
     */
    private function jobPaymentId(object $job): int
    {
        return (int) (new ReflectionProperty($job, 'paymentId'))->getValue($job);
    }
}
