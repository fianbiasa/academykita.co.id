<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Jobs\SyncEnrollmentProgress;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Jobs\SyncBatchStatus;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Status pendaftaran dan status batch dimajukan mengikuti tanggalnya.
 *
 * Tabel transisi sudah lama mendefinisikan `verified → active →
 * completed`, tetapi tidak ada satu pun aksi yang menjalankannya: area
 * kerja hanya punya Verifikasi dan Batalkan. Setiap pendaftaran
 * karenanya berhenti di `verified` selamanya, dan laporan kelulusan
 * yang menghitung `completed` selalu nol.
 */
class KemajuanPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function batch(array $atribut = []): Batch
    {
        return Batch::factory()->create([
            'status' => BatchStatus::Open,
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonth()->addDays(3)->toDateString(),
            ...$atribut,
        ]);
    }

    private function pendaftaran(Batch $batch, EnrollmentStatus $status): Enrollment
    {
        return Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'status' => $status,
        ]);
    }

    #[Test]
    public function pendaftaran_terverifikasi_menjadi_berjalan_saat_batchnya_dimulai(): void
    {
        $batch = $this->batch([
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ]);
        $satu = $this->pendaftaran($batch, EnrollmentStatus::Verified);

        (new SyncEnrollmentProgress)->handle();

        $this->assertSame(EnrollmentStatus::Active, $satu->refresh()->status);
    }

    /**
     * Transisinya `verified → active → completed`. Batch yang sudah
     * berakhir karenanya melewati `active` lebih dulu, dalam satu kali
     * jalan — melompatinya berarti memakai transisi yang tabelnya
     * sendiri melarang.
     */
    #[Test]
    public function pendaftaran_pada_batch_yang_sudah_berakhir_menjadi_selesai(): void
    {
        $batch = $this->batch([
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);
        $satu = $this->pendaftaran($batch, EnrollmentStatus::Verified);

        (new SyncEnrollmentProgress)->handle();

        $this->assertSame(EnrollmentStatus::Completed, $satu->refresh()->status);
    }

    #[Test]
    public function pendaftaran_yang_belum_diverifikasi_tidak_disentuh(): void
    {
        $batch = $this->batch([
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);
        $belumBayar = $this->pendaftaran($batch, EnrollmentStatus::PendingPayment);
        $dibatalkan = $this->pendaftaran($batch, EnrollmentStatus::Cancelled);

        (new SyncEnrollmentProgress)->handle();

        $this->assertSame(EnrollmentStatus::PendingPayment, $belumBayar->refresh()->status);
        $this->assertSame(EnrollmentStatus::Cancelled, $dibatalkan->refresh()->status);
    }

    /**
     * Peserta batch yang dibatalkan tidak menjalani apa pun. Menandainya
     * "Selesai" berarti laporan kelulusan menghitung pelatihan yang
     * tidak pernah terjadi.
     */
    #[Test]
    public function pendaftaran_pada_batch_yang_dibatalkan_tidak_disentuh(): void
    {
        $batch = $this->batch([
            'status' => BatchStatus::Cancelled,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);
        $satu = $this->pendaftaran($batch, EnrollmentStatus::Verified);

        (new SyncEnrollmentProgress)->handle();

        $this->assertSame(EnrollmentStatus::Verified, $satu->refresh()->status);
    }

    #[Test]
    public function batch_yang_hari_ini_dimulai_menjadi_sedang_berjalan(): void
    {
        $batch = $this->batch([
            'start_date' => today()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);

        (new SyncBatchStatus)->handle();

        $this->assertSame(BatchStatus::Running, $batch->refresh()->status);
    }

    #[Test]
    public function batch_yang_sudah_berakhir_menjadi_selesai(): void
    {
        $lewatSaatBerjalan = $this->batch([
            'status' => BatchStatus::Running,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);

        /*
         * Batch pendek yang tanggal mulai dan selesainya terlewat
         * sekaligus — perintah ini tidak pernah sempat menyentuhnya
         * saat sedang berjalan.
         */
        $terlewatSekaligus = $this->batch([
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(4)->toDateString(),
        ]);

        (new SyncBatchStatus)->handle();

        $this->assertSame(BatchStatus::Completed, $lewatSaatBerjalan->refresh()->status);
        $this->assertSame(BatchStatus::Completed, $terlewatSekaligus->refresh()->status);
    }

    /**
     * Draf dan batal adalah keputusan manusia, bukan akibat berlalunya
     * tanggal.
     */
    #[Test]
    public function batch_draf_dan_batal_tidak_disentuh(): void
    {
        $drafLewat = $this->batch([
            'status' => BatchStatus::Draft,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);
        $batalLewat = $this->batch([
            'status' => BatchStatus::Cancelled,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);

        /*
         * Yang tanggalnya SEDANG berjalan diuji terpisah. Keduanya
         * adalah satu-satunya yang dapat tertangkap kueri "jadikan
         * berjalan" — versi yang tanggalnya sudah lewat tidak pernah
         * memenuhi syaratnya, sehingga tanpa dua baris berikut
         * penjagaan pada kueri itu tidak terbukti sama sekali.
         */
        $drafBerjalan = $this->batch([
            'status' => BatchStatus::Draft,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ]);
        $batalBerjalan = $this->batch([
            'status' => BatchStatus::Cancelled,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ]);

        (new SyncBatchStatus)->handle();

        $this->assertSame(BatchStatus::Draft, $drafLewat->refresh()->status);
        $this->assertSame(BatchStatus::Cancelled, $batalLewat->refresh()->status);
        $this->assertSame(BatchStatus::Draft, $drafBerjalan->refresh()->status);
        $this->assertSame(BatchStatus::Cancelled, $batalBerjalan->refresh()->status);
    }

    #[Test]
    public function batch_yang_belum_dimulai_tidak_disentuh(): void
    {
        $batch = $this->batch();

        (new SyncBatchStatus)->handle();

        $this->assertSame(BatchStatus::Open, $batch->refresh()->status);
    }
}
