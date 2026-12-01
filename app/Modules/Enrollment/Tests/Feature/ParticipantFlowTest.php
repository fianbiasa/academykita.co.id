<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ParticipantFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        $this->seed(SettingSeeder::class);
    }

    private function participant(): User
    {
        return User::factory()->participant()->create();
    }

    private function openBatch(): Batch
    {
        return Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 10]);
    }

    private function uploadAllRequired(User $user, Enrollment $enrollment): void
    {
        foreach (DocumentType::required() as $type) {
            $this->actingAs($user)
                ->post("/peserta/pendaftaran/{$enrollment->registration_number}/berkas", [
                    'type' => $type->value,
                    'file' => UploadedFile::fake()->image('berkas.jpg'),
                ])
                ->assertSessionHasNoErrors();
        }
    }

    #[Test]
    public function peserta_dapat_mendaftar_dari_halaman_jadwal(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();

        $this->actingAs($user)
            ->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])
            ->assertSessionHasNoErrors();

        $enrollment = Enrollment::sole();

        $this->assertSame($user->id, $enrollment->user_id);
        // Langsung menunggu pembayaran, bukan menunggu berkas.
        $this->assertSame(EnrollmentStatus::PendingPayment, $enrollment->status);
    }

    #[Test]
    public function tamu_diarahkan_ke_login_saat_mendaftar(): void
    {
        $batch = $this->openBatch();

        $this->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])->assertRedirect('/login');
        $this->assertSame(0, Enrollment::count());
    }

    #[Test]
    public function staf_tidak_dapat_memakai_route_pendaftaran_peserta(): void
    {
        $batch = $this->openBatch();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])
            ->assertForbidden();
    }

    #[Test]
    public function kuota_penuh_ditampilkan_sebagai_pesan_bukan_error(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 1]);

        $this->actingAs($this->participant())->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);

        $this->actingAs($this->participant())
            ->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])
            ->assertSessionHasErrors('batch');
    }

    #[Test]
    public function peserta_hanya_melihat_pendaftarannya_sendiri(): void
    {
        $milikOrangLain = Enrollment::factory()->create();

        $this->actingAs($this->participant())
            ->get("/peserta/pendaftaran/{$milikOrangLain->registration_number}")
            ->assertForbidden();
    }

    #[Test]
    public function halaman_pendaftaran_menampilkan_berkas_yang_belum_lengkap(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();
        $this->actingAs($user)->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);
        $enrollment = Enrollment::sole();

        $this->actingAs($user)
            ->get("/peserta/pendaftaran/{$enrollment->registration_number}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('participant/enrollments/show')
                ->where('enrollment.documentsComplete', false)
                ->has('enrollment.missingDocuments', 3));
    }

    /**
     * Kebalikan dari aturan lama, dan itu disengaja.
     *
     * Dulu pembayaran ditolak sampai KTP, ijazah, dan pas foto terunggah
     * — titik peserta paling banyak berhenti. Pagarnya tidak hilang,
     * hanya pindah: lihat berkas_tetap_wajib_sebelum_diverifikasi.
     */
    #[Test]
    public function berkas_tidak_lagi_menghalangi_pembayaran(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();

        $this->actingAs($user)
            ->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])
            ->assertSessionHasNoErrors();

        $enrollment = Enrollment::sole();

        $this->assertSame(0, $enrollment->load('documents')->documents->count());
        $this->assertSame(1, Payment::count());
        $this->assertSame(EnrollmentStatus::PendingPayment, $enrollment->status);
    }

    /**
     * Pagar yang menggantikannya. Peserta boleh membayar tanpa berkas,
     * tetapi tidak boleh ikut pelatihan tanpa berkas: staf tidak dapat
     * memverifikasi pendaftaran yang berkasnya belum lengkap.
     */
    #[Test]
    public function berkas_tetap_wajib_sebelum_diverifikasi(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();
        $this->actingAs($user)->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);

        $enrollment = Enrollment::sole();
        $enrollment->transitionTo(EnrollmentStatus::Paid);

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/pendaftaran/{$enrollment->registration_number}/verifikasi")
            ->assertSessionHasErrors('verify');

        $this->assertSame(EnrollmentStatus::Paid, $enrollment->fresh()->status);
    }

    #[Test]
    public function alur_lengkap_dari_daftar_sampai_tagihan_terbit(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();

        // Satu penekanan tombol: pendaftaran dan tagihannya terbit
        // bersamaan, tanpa halaman perantara.
        $this->actingAs($user)
            ->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])
            ->assertSessionHasNoErrors();

        $enrollment = Enrollment::sole();
        $payment = Payment::sole();

        $this->assertSame(EnrollmentStatus::PendingPayment, $enrollment->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame($enrollment->total_amount, $payment->total_amount);
    }

    #[Test]
    public function halaman_tagihan_menampilkan_instruksi_rekening_resmi(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();
        $this->actingAs($user)->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);
        $enrollment = Enrollment::sole();
        $this->uploadAllRequired($user, $enrollment);
        $this->actingAs($user)->post("/peserta/pendaftaran/{$enrollment->registration_number}/lanjut-bayar");

        $payment = Payment::sole();

        $this->actingAs($user)
            ->get("/peserta/pembayaran/{$payment->invoice_number}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('participant/payments/show')
                ->where('instruction.details.Nomor Rekening', '663201000013569'));
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_tagihan_orang_lain(): void
    {
        $payment = Payment::factory()->create();

        $this->actingAs($this->participant())
            ->get("/peserta/pembayaran/{$payment->invoice_number}")
            ->assertForbidden();
    }

    #[Test]
    public function membatalkan_pendaftaran_melepaskan_kursinya(): void
    {
        $user = $this->participant();
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 1]);
        $this->actingAs($user)->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);
        $enrollment = Enrollment::sole();

        $this->actingAs($user)
            ->delete("/peserta/pendaftaran/{$enrollment->registration_number}")
            ->assertSessionHasNoErrors();

        $this->assertSame(EnrollmentStatus::Cancelled, $enrollment->fresh()->status);

        // Kursi kembali tersedia untuk pendaftar lain.
        $this->actingAs($this->participant())
            ->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual'])
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function dashboard_menonjolkan_hal_yang_perlu_diselesaikan(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();
        $this->actingAs($user)->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);

        $this->actingAs($user)
            ->get('/peserta')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('participant/dashboard')
                ->where('stats.awaitingAction', 1)
                ->has('actionItems', 1));
    }

    /**
     * Tombol "Lanjut ke Pembayaran" harus benar-benar sampai ke halaman
     * tagihannya. Pengujian lain di berkas ini merakit sendiri URL-nya
     * dari invoice_number, sehingga redirect aplikasinya tidak pernah
     * ikut teruji — dan selama itu tombolnya mendarat di 404.
     */
    #[Test]
    public function lanjut_ke_pembayaran_membuka_halaman_tagihan(): void
    {
        $user = $this->participant();
        $batch = $this->openBatch();

        $this->actingAs($user)->post("/jadwal/{$batch->code}/daftar/bayar", ['metode' => 'manual']);
        $enrollment = Enrollment::sole();

        $this->actingAs($user)
            ->followingRedirects()
            ->post("/peserta/pendaftaran/{$enrollment->registration_number}/lanjut-bayar")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('participant/payments/show'));
    }
}
