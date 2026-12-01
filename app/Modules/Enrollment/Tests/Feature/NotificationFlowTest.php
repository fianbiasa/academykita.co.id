<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Actions\UploadEnrollmentDocument;
use App\Modules\Enrollment\Contracts\EnrollmentCreator;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendKirimEmail;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Memastikan setiap perubahan status yang penting bagi peserta benar-benar
 * memicu email — bukan sekadar mengubah baris di basis data.
 */
class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    #[Test]
    public function mendaftar_memicu_email_ke_peserta(): void
    {
        $participant = User::factory()->participant()->create();
        $batch = Batch::factory()->create(['status' => BatchStatus::Open]);

        app(EnrollmentCreator::class)->create($batch, $participant);

        Queue::assertPushed(SendKirimEmail::class);
    }

    #[Test]
    public function berkas_ditolak_memicu_email_berisi_alasannya(): void
    {
        $enrollment = Enrollment::factory()->create();
        $document = app(UploadEnrollmentDocument::class)->handle(
            $enrollment,
            DocumentType::Ktp,
            UploadedFile::fake()->image('ktp.jpg'),
        );

        Queue::fake();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/berkas/{$document->id}/tolak", [
                'reason' => 'Pindaian KTP buram dan tidak terbaca.',
            ])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendKirimEmail::class);
    }

    #[Test]
    public function pembayaran_lunas_memicu_email_ke_pembayar(): void
    {
        $enrollment = Enrollment::factory()->status(EnrollmentStatus::PendingPayment)->create();
        $payment = app(PaymentCreator::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $enrollment->total_amount,
        )['payment'];

        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );

        Queue::fake();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/pembayaran/bukti/{$proof->id}/setujui")
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendKirimEmail::class);
    }

    #[Test]
    public function verifikasi_pendaftaran_memicu_email(): void
    {
        $enrollment = Enrollment::factory()->status(EnrollmentStatus::Paid)->create();
        $staff = User::factory()->staff()->create();

        foreach (DocumentType::required() as $type) {
            $document = app(UploadEnrollmentDocument::class)->handle(
                $enrollment,
                $type,
                UploadedFile::fake()->image('berkas.jpg'),
            );
            $this->actingAs($staff)->post("/admin/berkas/{$document->id}/setujui");
        }

        Queue::fake();

        $this->actingAs($staff)
            ->post("/admin/pendaftaran/{$enrollment->registration_number}/verifikasi")
            ->assertSessionHasNoErrors();

        Queue::assertPushed(SendKirimEmail::class);
    }

    #[Test]
    public function permintaan_korporat_memicu_email_ke_tim_kita(): void
    {
        $this->post('/pelatihan-perusahaan', [
            'company_name' => 'PT Konstruksi Jaya',
            'contact_name' => 'Siti Rahayu',
            'contact_email' => 'siti@konstruksijaya.test',
            'contact_phone' => '+628123456789',
        ])->assertSessionHasNoErrors();

        Queue::assertPushed(SendKirimEmail::class);
    }

    /**
     * Pembayaran bersifat polimorfik dan juga melayani tiket acara serta
     * kelas online. Listener modul Enrollment harus melewatinya begitu
     * saja — modul pemilik objeknyalah yang bertanggung jawab memberi
     * tahu peserta.
     *
     * Yang diperiksa adalah surat milik Enrollment, bukan semua surat.
     * Sejak Billing mengabari tim KITA atas setiap tagihan yang lunas,
     * selalu ada satu job email yang terantre di sini — dan itu memang
     * seharusnya.
     */
    #[Test]
    public function pembayaran_bukan_pendaftaran_diabaikan_tanpa_error(): void
    {
        $payment = Payment::factory()->create();
        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );

        Queue::fake();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/pembayaran/bukti/{$proof->id}/setujui")
            ->assertSessionHasNoErrors();

        Queue::assertNotPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => $job->purpose === 'payment.verified',
        );

        // Dan tim KITA tetap diberi tahu, oleh modul Billing.
        Queue::assertPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => $job->purpose === 'payment.staff',
        );
    }

    /**
     * Setelah lunas, yang menunggu peserta adalah berkasnya — bukan
     * tagihan yang sudah dibayar.
     *
     * Urutannya berubah ketika berkas tidak lagi mendahului pembayaran,
     * dan ajakan yang masih menunjuk tagihan lunas membuat peserta
     * berputar-putar di halaman yang tidak menyisakan satu pun tindakan.
     */
    #[Test]
    public function email_lunas_mengarahkan_peserta_ke_berkasnya(): void
    {
        $enrollment = Enrollment::factory()->create();
        $payment = Payment::factory()->create([
            'payable_type' => $enrollment->getMorphClass(),
            'payable_id' => $enrollment->getKey(),
            'user_id' => $enrollment->user_id,
        ]);

        Queue::fake();

        PaymentSucceeded::dispatch($payment);

        Queue::assertPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => $job->purpose === 'payment.verified'
                && str_contains($job->html, $enrollment->registration_number),
        );
    }
}
