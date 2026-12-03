<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Alur;

use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Siapa yang boleh membatalkan pendaftaran, dan sampai kapan.
 *
 * Pembatalan TIDAK mengembalikan uang. Status Refunded tidak pernah
 * ditetapkan di mana pun dalam aplikasi ini, dan `cancelled` adalah
 * ujung mati — tabel transisinya tidak punya satu pun langkah keluar,
 * sehingga staf tidak dapat memulihkannya.
 *
 * Karena itu batasnya uang, bukan tanggal: selama belum membayar,
 * peserta bebas membatalkan sendiri. Setelah uangnya masuk, satu klik
 * akan menghanguskan seluruh biayanya tanpa dapat ditarik kembali oleh
 * siapa pun, jadi pembatalannya menjadi urusan staf.
 *
 * Sebelumnya tombolnya justru disembunyikan tepat pada status
 * `verified` — peserta lunas yang pelatihannya belum mulai — dan
 * ditampilkan saat pelatihan sedang berjalan.
 */
class PembatalanPendaftaranTest extends TestCase
{
    use MembangunPelatihan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPeran();
    }

    #[Test]
    public function peserta_yang_belum_membayar_dapat_membatalkan_sendiri(): void
    {
        $pendaftaran = $this->daftarkanPeserta($this->batch());

        $this->assertSame(EnrollmentStatus::PendingDocuments, $pendaftaran->status);

        $this->actingAs($this->peserta)
            ->delete(route('peserta.enrollments.cancel', $pendaftaran))
            ->assertSessionHasNoErrors();

        $this->assertSame(EnrollmentStatus::Cancelled, $pendaftaran->refresh()->status);
        $this->assertNotNull($pendaftaran->cancelled_at);
    }

    #[Test]
    public function peserta_yang_sudah_lunas_tidak_dapat_membatalkan_sendiri(): void
    {
        $pendaftaran = $this->daftarkanPeserta($this->batch());
        $this->lengkapiBerkas($pendaftaran);
        $this->bayar($pendaftaran);

        $this->assertSame(EnrollmentStatus::Paid, $pendaftaran->refresh()->status);

        $this->actingAs($this->peserta)
            ->delete(route('peserta.enrollments.cancel', $pendaftaran))
            ->assertForbidden();

        $this->assertSame(EnrollmentStatus::Paid, $pendaftaran->refresh()->status);
    }

    #[Test]
    public function peserta_terverifikasi_yang_pelatihannya_belum_mulai_tetap_harus_lewat_staf(): void
    {
        $pendaftaran = $this->pendaftaranTerverifikasi();

        $this->assertSame(EnrollmentStatus::Verified, $pendaftaran->status);

        $this->actingAs($this->peserta)
            ->delete(route('peserta.enrollments.cancel', $pendaftaran))
            ->assertForbidden();

        $this->assertSame(EnrollmentStatus::Verified, $pendaftaran->refresh()->status);
    }

    #[Test]
    public function peserta_tidak_dapat_membatalkan_pelatihan_yang_sedang_berjalan(): void
    {
        $pendaftaran = $this->pendaftaranTerverifikasi();
        $pendaftaran->transitionTo(EnrollmentStatus::Active);

        /*
         * Inilah kebalikan yang paling merugikan. Tombolnya dulu justru
         * MUNCUL di sini — peserta yang sudah duduk di kelas, sudah
         * membayar penuh, dan tinggal menunggu sertifikat.
         */
        $this->actingAs($this->peserta)
            ->delete(route('peserta.enrollments.cancel', $pendaftaran))
            ->assertForbidden();

        $this->assertSame(EnrollmentStatus::Active, $pendaftaran->refresh()->status);
    }

    #[Test]
    public function pendaftaran_yang_sudah_selesai_tidak_dapat_dibatalkan_siapa_pun(): void
    {
        $pendaftaran = $this->pendaftaranTerverifikasi();
        $pendaftaran->transitionTo(EnrollmentStatus::Active);
        $pendaftaran->transitionTo(EnrollmentStatus::Completed);

        $this->actingAs($this->peserta)
            ->delete(route('peserta.enrollments.cancel', $pendaftaran))
            ->assertForbidden();

        $this->actingAs($this->staf)
            ->post(route('admin.enrollments.cancel', $pendaftaran), ['reason' => 'Permintaan peserta.'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(EnrollmentStatus::Completed, $pendaftaran->refresh()->status);
    }

    #[Test]
    public function staf_tetap_dapat_membatalkan_pendaftaran_yang_sudah_lunas(): void
    {
        $pendaftaran = $this->pendaftaranTerverifikasi();

        $this->actingAs($this->staf)
            ->post(route('admin.enrollments.cancel', $pendaftaran), [
                'reason' => 'Peserta mengundurkan diri, biaya dialihkan ke batch berikutnya.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(EnrollmentStatus::Cancelled, $pendaftaran->refresh()->status);
    }

    #[Test]
    public function pembatalan_oleh_peserta_meninggalkan_jejak_audit(): void
    {
        $pendaftaran = $this->daftarkanPeserta($this->batch());

        $this->actingAs($this->peserta)
            ->delete(route('peserta.enrollments.cancel', $pendaftaran), [
                'reason' => 'Jadwalnya bentrok dengan tugas kantor.',
            ])
            ->assertSessionHasNoErrors();

        $jejak = ActivityLog::where('action', 'enrollment.cancelled')->latest('id')->firstOrFail();

        $this->assertStringContainsString($pendaftaran->registration_number, (string) $jejak->description);
        $this->assertSame('Jadwalnya bentrok dengan tugas kantor.', $jejak->properties['reason'] ?? null);
    }

    #[Test]
    public function layar_peserta_mengikuti_policy_yang_sama_persis(): void
    {
        $pendaftaran = $this->daftarkanPeserta($this->batch());

        // Belum bayar: tombolnya ada, dan tidak ada anjuran menghubungi staf.
        $this->actingAs($this->peserta)
            ->get(route('peserta.enrollments.show', $pendaftaran))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollment.canCancel', true)
                ->where('enrollment.cancelNeedsStaff', false)
                ->etc());

        $this->lengkapiBerkas($pendaftaran);
        $this->bayar($pendaftaran);

        // Sudah lunas: tombolnya hilang, diganti anjuran menghubungi staf.
        $this->actingAs($this->peserta)
            ->get(route('peserta.enrollments.show', $pendaftaran))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollment.canCancel', false)
                ->where('enrollment.cancelNeedsStaff', true)
                ->etc());
    }

    #[Test]
    public function pembatalan_tidak_menyentuh_tagihan_yang_sudah_lunas(): void
    {
        $pendaftaran = $this->pendaftaranTerverifikasi();

        $tagihan = Payment::where('payable_type', $pendaftaran->getMorphClass())
            ->where('payable_id', $pendaftaran->getKey())
            ->firstOrFail();

        $this->actingAs($this->staf)
            ->post(route('admin.enrollments.cancel', $pendaftaran), ['reason' => 'Dibatalkan atas permintaan.'])
            ->assertSessionHasNoErrors();

        /*
         * Dicatat apa adanya, bukan diasumsikan benar: tagihannya tetap
         * lunas dan tidak ada refund yang terjadi. Selama jalur
         * pengembalian dana belum ada, uangnya diselesaikan di luar
         * sistem — dan tes ini yang akan gagal pada hari jalur itu
         * dibuat, menandai bahwa perilakunya berubah.
         */
        $this->assertSame('paid', $tagihan->refresh()->status->value);
        $this->assertNull($tagihan->refunded_at);
    }

    private function batch(): Batch
    {
        return $this->buatBatch($this->buatSkema($this->buatBidang(), $this->buatLembaga()));
    }

    private function pendaftaranTerverifikasi(): Enrollment
    {
        $pendaftaran = $this->daftarkanPeserta($this->batch());
        $this->verifikasi($pendaftaran);

        return $pendaftaran->refresh();
    }
}
