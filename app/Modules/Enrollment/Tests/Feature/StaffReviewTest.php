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
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Actions\UploadEnrollmentDocument;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StaffReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        $this->seed(SettingSeeder::class);
    }

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    private function uploadAll(Enrollment $enrollment): void
    {
        foreach (DocumentType::required() as $type) {
            app(UploadEnrollmentDocument::class)->handle(
                $enrollment,
                $type,
                UploadedFile::fake()->image('berkas.jpg'),
            );
        }
    }

    private function approveAll(Enrollment $enrollment, User $staff): void
    {
        foreach ($enrollment->documents as $document) {
            $this->actingAs($staff)->post("/admin/berkas/{$document->id}/setujui");
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function staffPages(): array
    {
        return [
            'pendaftaran' => ['/admin/pendaftaran'],
            'berkas' => ['/admin/berkas'],
            'pembayaran' => ['/admin/pembayaran'],
        ];
    }

    #[Test]
    #[DataProvider('staffPages')]
    public function staf_dapat_membuka_antrean(string $uri): void
    {
        $this->actingAs($this->staff())->get($uri)->assertOk();
    }

    #[Test]
    #[DataProvider('staffPages')]
    public function peserta_dan_mentor_ditolak_di_antrean_staf(string $uri): void
    {
        foreach ([UserRole::Participant, UserRole::Mentor] as $role) {
            $this->actingAs(User::factory()->role($role)->create())
                ->get($uri)
                ->assertForbidden();
        }
    }

    #[Test]
    public function staf_dapat_menyetujui_berkas(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->uploadAll($enrollment);
        $document = $enrollment->documents()->first();
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post("/admin/berkas/{$document->id}/setujui")
            ->assertSessionHasNoErrors();

        $document->refresh();

        $this->assertSame(ReviewStatus::Approved, $document->status);
        $this->assertSame($staff->id, $document->reviewed_by);
        $this->assertNotNull($document->reviewed_at);
    }

    #[Test]
    public function penolakan_berkas_wajib_menyertakan_alasan(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->uploadAll($enrollment);
        $document = $enrollment->documents()->first();

        $this->actingAs($this->staff())
            ->post("/admin/berkas/{$document->id}/tolak", ['reason' => 'pendek'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(ReviewStatus::Pending, $document->fresh()->status);
    }

    #[Test]
    public function berkas_yang_ditolak_menyimpan_alasannya(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->uploadAll($enrollment);
        $document = $enrollment->documents()->first();

        $this->actingAs($this->staff())
            ->post("/admin/berkas/{$document->id}/tolak", [
                'reason' => 'Pindaian KTP buram dan tidak terbaca.',
            ])
            ->assertSessionHasNoErrors();

        $document->refresh();

        $this->assertSame(ReviewStatus::Rejected, $document->status);
        $this->assertSame('Pindaian KTP buram dan tidak terbaca.', $document->rejection_reason);
    }

    #[Test]
    public function peserta_tidak_dapat_menyetujui_berkasnya_sendiri(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->uploadAll($enrollment);
        $document = $enrollment->documents()->first();

        $this->actingAs($enrollment->participant)
            ->post("/admin/berkas/{$document->id}/setujui")
            ->assertForbidden();

        $this->assertSame(ReviewStatus::Pending, $document->fresh()->status);
    }

    #[Test]
    public function pendaftaran_tidak_dapat_diverifikasi_sebelum_berkas_disetujui(): void
    {
        $enrollment = Enrollment::factory()->status(EnrollmentStatus::Paid)->create();
        $this->uploadAll($enrollment);

        $this->actingAs($this->staff())
            ->post("/admin/pendaftaran/{$enrollment->registration_number}/verifikasi")
            ->assertSessionHasErrors('verify');

        $this->assertSame(EnrollmentStatus::Paid, $enrollment->fresh()->status);
    }

    #[Test]
    public function pendaftaran_tidak_dapat_diverifikasi_sebelum_dibayar(): void
    {
        $enrollment = Enrollment::factory()->status(EnrollmentStatus::PendingPayment)->create();
        $staff = $this->staff();
        $this->uploadAll($enrollment);
        $this->approveAll($enrollment->fresh()->load('documents'), $staff);

        // Berkas lengkap, tetapi status masih menunggu pembayaran: transisi
        // ke "terverifikasi" tidak sah menurut mesin status.
        $this->actingAs($staff)
            ->post("/admin/pendaftaran/{$enrollment->registration_number}/verifikasi")
            ->assertSessionHasErrors('verify');

        $this->assertSame(EnrollmentStatus::PendingPayment, $enrollment->fresh()->status);
    }

    #[Test]
    public function verifikasi_berhasil_setelah_berkas_dan_pembayaran_beres(): void
    {
        $enrollment = Enrollment::factory()->status(EnrollmentStatus::Paid)->create();
        $staff = $this->staff();
        $this->uploadAll($enrollment);
        $this->approveAll($enrollment->fresh()->load('documents'), $staff);

        $this->actingAs($staff)
            ->post("/admin/pendaftaran/{$enrollment->registration_number}/verifikasi")
            ->assertSessionHasNoErrors();

        $enrollment->refresh();

        $this->assertSame(EnrollmentStatus::Verified, $enrollment->status);
        $this->assertSame($staff->id, $enrollment->verified_by);
        $this->assertNotNull($enrollment->verified_at);
    }

    #[Test]
    public function staf_menyetujui_bukti_transfer_lalu_pendaftaran_ikut_berpindah(): void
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

        $this->actingAs($this->staff())
            ->post("/admin/pembayaran/bukti/{$proof->id}/setujui")
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(EnrollmentStatus::Paid, $enrollment->fresh()->status);
    }

    #[Test]
    public function bukti_transfer_tidak_dapat_disetujui_dua_kali(): void
    {
        $payment = Payment::factory()->create();
        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );
        $staff = $this->staff();

        $this->actingAs($staff)->post("/admin/pembayaran/bukti/{$proof->id}/setujui");

        $this->actingAs($staff)
            ->post("/admin/pembayaran/bukti/{$proof->id}/setujui")
            ->assertSessionHasErrors('proof');
    }

    #[Test]
    public function peserta_tidak_dapat_menyetujui_pembayarannya_sendiri(): void
    {
        $payment = Payment::factory()->create();
        $proof = app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi'],
        );

        $this->actingAs($payment->payer)
            ->post("/admin/pembayaran/bukti/{$proof->id}/setujui")
            ->assertForbidden();

        $this->assertNotSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    #[Test]
    public function selisih_nominal_ditandai_untuk_staf(): void
    {
        $payment = Payment::factory()->create(['total_amount' => 5_000_000]);
        app(SubmitPaymentProof::class)->handle(
            $payment,
            UploadedFile::fake()->image('bukti.jpg'),
            ['sender_name' => 'Budi', 'amount' => 4_500_000],
        );

        $this->actingAs($this->staff())
            ->get('/admin/pembayaran')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('payments.data.0.proofs.0.amountMatches', false));
    }

    #[Test]
    public function pembatalan_oleh_staf_wajib_menyertakan_alasan(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs($this->staff())
            ->post("/admin/pendaftaran/{$enrollment->registration_number}/batal")
            ->assertSessionHasErrors('reason');
    }

    #[Test]
    public function ekspor_peserta_menghasilkan_csv(): void
    {
        $enrollment = Enrollment::factory()->create();

        $response = $this->actingAs($this->staff())
            ->get("/admin/batch/{$enrollment->batch_id}/peserta.csv");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $body = $response->streamedContent();

        $this->assertStringContainsString('No. Pendaftaran', $body);
        $this->assertStringContainsString($enrollment->registration_number, $body);
        $this->assertStringContainsString($enrollment->participant->name, $body);
    }

    #[Test]
    public function nik_tidak_pernah_dikirim_ke_halaman_detail_staf(): void
    {
        $enrollment = Enrollment::factory()->create();
        $enrollment->participant->participantProfile()->updateOrCreate([], ['nik' => '3404011234567890']);

        $this->actingAs($this->staff())
            ->get("/admin/pendaftaran/{$enrollment->registration_number}")
            ->assertOk()
            ->assertDontSee('3404011234567890');
    }

    #[Test]
    public function path_berkas_tidak_pernah_bocor_ke_antrean_staf(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->uploadAll($enrollment);
        $path = EnrollmentDocument::first()->file_path;

        $this->actingAs($this->staff())
            ->get('/admin/berkas')
            ->assertOk()
            ->assertDontSee($path);
    }

    /**
     * Halaman detail pendaftaran punya tombol "Ekspor peserta batch".
     * Route-nya terikat pada id batch, sementara halamannya sempat
     * menyusun URL sendiri dari KODE batch — tombolnya selalu 404 dan
     * tidak ada yang menyadarinya, karena URL yang ditulis tangan tidak
     * ikut rusak saat route berubah.
     */
    #[Test]
    public function halaman_detail_mengirim_id_batch_untuk_tautan_ekspor(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.enrollments.show', $enrollment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollment.batch.id', $enrollment->batch_id));
    }

    #[Test]
    public function ekspor_peserta_batch_dapat_diunduh_staf(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.enrollments.export', $enrollment->batch_id))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    /**
     * Pendaftaran yang sudah Selesai berarti pesertanya lulus dan
     * memegang sertifikat. Membatalkannya membuat catatan kelulusan dan
     * status pendaftaran saling bertentangan.
     */
    #[Test]
    public function pendaftaran_yang_sudah_selesai_tidak_dapat_dibatalkan_staf(): void
    {
        $enrollment = Enrollment::factory()->create([
            'status' => EnrollmentStatus::Completed,
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.cancel', $enrollment), [
                'reason' => 'Permintaan peserta lewat telepon.',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(
            EnrollmentStatus::Completed,
            $enrollment->refresh()->status,
        );
    }

    #[Test]
    public function pendaftaran_yang_masih_berjalan_tetap_dapat_dibatalkan(): void
    {
        $enrollment = Enrollment::factory()->create([
            'status' => EnrollmentStatus::PendingPayment,
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.cancel', $enrollment), [
                'reason' => 'Peserta mengundurkan diri sebelum pelatihan.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            EnrollmentStatus::Cancelled,
            $enrollment->refresh()->status,
        );
    }
}
