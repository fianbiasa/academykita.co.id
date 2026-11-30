<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Tests\Feature;

use App\Concerns\CountsBatchSeats;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Sisa kursi yang ditampilkan ke publik.
 *
 * Angka ini mendorong keputusan — "tersisa 2 kursi" membuat orang
 * mendaftar hari itu juga — dan tombol "Daftar" berubah menjadi "Detail"
 * karenanya. Salah, calon peserta diundang mendaftar ke batch penuh lalu
 * ditolak di langkah terakhir.
 */
class SisaKursiTest extends TestCase
{
    use CountsBatchSeats, RefreshDatabase;

    private function batchWithEnrollments(int $quota, int $taken): Batch
    {
        $batch = Batch::factory()->create(['quota' => $quota, 'company_id' => null]);

        Enrollment::factory()->count($taken)->create([
            'batch_id' => $batch->id,
            'status' => EnrollmentStatus::Verified,
        ]);

        return $batch;
    }

    #[Test]
    public function sisa_kursi_mengurangi_pendaftar_yang_sudah_masuk(): void
    {
        $batch = $this->batchWithEnrollments(quota: 20, taken: 15);

        $this->assertSame(5, $this->loadSeatsTaken($batch->fresh())->seatsLeft());
    }

    #[Test]
    public function batch_penuh_dilaporkan_penuh(): void
    {
        $batch = $this->batchWithEnrollments(quota: 3, taken: 3);

        $this->assertTrue($this->loadSeatsTaken($batch->fresh())->isFull());
        $this->assertFalse($this->loadSeatsTaken($batch->fresh())->acceptsRegistration());
    }

    #[Test]
    public function pendaftaran_yang_dibatalkan_melepaskan_kursinya(): void
    {
        $batch = $this->batchWithEnrollments(quota: 3, taken: 3);

        Enrollment::where('batch_id', $batch->id)
            ->first()
            ->update(['status' => EnrollmentStatus::Cancelled]);

        $this->assertSame(1, $this->loadSeatsTaken($batch->fresh())->seatsLeft());
    }

    /**
     * Halaman jadwal publik adalah tempat angka ini paling berpengaruh.
     */
    #[Test]
    public function halaman_jadwal_publik_melaporkan_sisa_kursi_yang_benar(): void
    {
        $batch = $this->batchWithEnrollments(quota: 10, taken: 8);
        $batch->update([
            'start_date' => today()->addMonth(),
            'end_date' => today()->addMonth()->addDays(3),
        ]);

        $this->get(route('batches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('batches.data.0.seatsLeft', 2));
    }

    #[Test]
    public function halaman_detail_batch_melaporkan_sisa_kursi_yang_benar(): void
    {
        $batch = $this->batchWithEnrollments(quota: 10, taken: 10);
        $batch->update([
            'start_date' => today()->addMonth(),
            'end_date' => today()->addMonth()->addDays(3),
        ]);

        $this->get(route('batches.show', $batch))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('batch.seatsLeft', 0)
                ->where('batch.acceptsRegistration', false));
    }
}
