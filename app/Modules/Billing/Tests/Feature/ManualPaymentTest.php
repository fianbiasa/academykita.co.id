<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Actions\CreatePayment;
use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Actions\VerifyManualPayment;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        $this->seed(SettingSeeder::class);
    }

    private function createPaymentFor(Enrollment $enrollment): Payment
    {
        return app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $enrollment->total_amount,
        )['payment'];
    }

    #[Test]
    public function instruksi_transfer_memuat_rekening_resmi_kita(): void
    {
        $enrollment = Enrollment::factory()->create();

        $result = app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            5_000_000,
        );

        $details = $result['instruction']->details;

        $this->assertSame('bank_transfer', $result['instruction']->kind);
        $this->assertSame('Bank Rakyat Indonesia (BRI)', $details['Bank']);
        $this->assertSame('663201000013569', $details['Nomor Rekening']);
        $this->assertSame('PT. Kompetensi Indonesia Training Academy', $details['Atas Nama']);
    }

    #[Test]
    public function tagihan_terbuka_tidak_digandakan_saat_dibuat_ulang(): void
    {
        $enrollment = Enrollment::factory()->create();

        $first = $this->createPaymentFor($enrollment);
        $second = $this->createPaymentFor($enrollment);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Payment::count());
    }

    #[Test]
    public function nomor_invoice_berurutan(): void
    {
        $numbers = collect(range(1, 3))
            ->map(fn (): string => $this->createPaymentFor(Enrollment::factory()->create())->invoice_number)
            ->all();

        $year = now()->year;

        $this->assertSame([
            "INV-{$year}-000001",
            "INV-{$year}-000002",
            "INV-{$year}-000003",
        ], $numbers);
    }

    #[Test]
    public function mengunggah_bukti_memindahkan_tagihan_ke_antrean_verifikasi(): void
    {
        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti transfer.jpg'),
            ['sender_name' => 'Budi Santoso', 'sender_bank' => 'BCA'],
        );

        $this->assertSame(PaymentStatus::AwaitingVerification, $payment->fresh()->status);
        $this->assertSame(ReviewStatus::Pending, $proof->status);
        Storage::disk('private')->assertExists($proof->file_path);
        $this->assertStringNotContainsString('bukti transfer', $proof->file_path);
    }

    #[Test]
    public function bukti_transfer_tidak_pernah_melunasi_tagihan_dengan_sendirinya(): void
    {
        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );

        $this->assertNotSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    #[Test]
    public function staf_menyetujui_bukti_lalu_tagihan_lunas(): void
    {
        $payment = $this->createPaymentFor(Enrollment::factory()->create());
        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );
        $staff = User::factory()->staff()->create();

        app(VerifyManualPayment::class)->approve($proof, $staff);

        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame($staff->id, $payment->verified_by);
        $this->assertSame(ReviewStatus::Approved, $proof->fresh()->status);
    }

    #[Test]
    public function pelunasan_memindahkan_pendaftaran_lewat_event(): void
    {
        $enrollment = Enrollment::factory()
            ->status(EnrollmentStatus::PendingPayment)
            ->create();

        $payment = $this->createPaymentFor($enrollment);
        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );

        app(VerifyManualPayment::class)->approve($proof, User::factory()->staff()->create());

        $this->assertSame(EnrollmentStatus::Paid, $enrollment->fresh()->status);
    }

    #[Test]
    public function penolakan_mengembalikan_tagihan_agar_peserta_dapat_mengunggah_ulang(): void
    {
        $payment = $this->createPaymentFor(Enrollment::factory()->create());
        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );

        app(VerifyManualPayment::class)->reject(
            $proof,
            User::factory()->staff()->create(),
            'Nominal tidak sesuai tagihan.',
        );

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(ReviewStatus::Rejected, $proof->fresh()->status);
        $this->assertSame('Nominal tidak sesuai tagihan.', $proof->fresh()->rejection_reason);
    }

    #[Test]
    public function tagihan_lunas_menolak_unggahan_bukti_baru(): void
    {
        $payment = Payment::factory()->paid()->create();

        $this->expectException(LogicException::class);

        app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );
    }

    #[Test]
    public function pencocokan_nominal_menolak_selisih_sekecil_apa_pun(): void
    {
        $payment = Payment::factory()->create(['total_amount' => 5_000_000]);

        $this->assertTrue($payment->amountMatches(5_000_000));
        $this->assertTrue($payment->amountMatches('5000000.00'));
        $this->assertFalse($payment->amountMatches(4_999_999.99));
        $this->assertFalse($payment->amountMatches(5_000_000.01));
    }

    #[Test]
    public function pembayaran_online_belum_tersedia_dan_ditolak_dengan_jelas(): void
    {
        $this->expectExceptionMessage('Pembayaran online belum tersedia');

        app(CreatePayment::class)->handle(
            Enrollment::factory()->create(),
            User::factory()->participant()->create(),
            5_000_000,
            PaymentProvider::Duitku,
        );
    }
}
