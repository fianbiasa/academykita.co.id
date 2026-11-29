<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Contracts\EnrollmentCreator;
use App\Modules\Enrollment\Enums\EnrollmentSource;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Exceptions\AlreadyEnrolled;
use App\Modules\Enrollment\Exceptions\SeatUnavailable;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function creator(): EnrollmentCreator
    {
        return app(EnrollmentCreator::class);
    }

    #[Test]
    public function pendaftaran_menyalin_harga_batch_saat_itu(): void
    {
        $batch = Batch::factory()->create([
            'status' => BatchStatus::Open,
            'price' => 5_000_000,
        ]);

        $enrollment = $this->creator()->create($batch, User::factory()->participant()->create());

        $this->assertSame('5000000.00', $enrollment->price);
        $this->assertSame('5000000.00', $enrollment->total_amount);
        $this->assertSame(EnrollmentStatus::PendingDocuments, $enrollment->status);
    }

    #[Test]
    public function harga_pendaftaran_tidak_berubah_ketika_harga_batch_diubah(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'price' => 5_000_000]);
        $enrollment = $this->creator()->create($batch, User::factory()->participant()->create());

        $batch->update(['price' => 9_000_000]);

        $this->assertSame('5000000.00', $enrollment->fresh()->price);
    }

    #[Test]
    public function harga_early_bird_dipakai_bila_masih_berlaku(): void
    {
        $batch = Batch::factory()->create([
            'status' => BatchStatus::Open,
            'price' => 5_000_000,
            'early_bird_price' => 4_000_000,
            'early_bird_until' => today()->addWeek(),
        ]);

        $enrollment = $this->creator()->create($batch, User::factory()->participant()->create());

        $this->assertSame('4000000.00', $enrollment->price);
    }

    #[Test]
    public function kuota_terakhir_hanya_dapat_direbut_satu_pendaftar(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 1]);

        $this->creator()->create($batch, User::factory()->participant()->create());

        $this->expectException(SeatUnavailable::class);
        $this->creator()->create($batch, User::factory()->participant()->create());
    }

    /**
     * Tabel transisinya sudah diuji terpisah di EnrollmentStatusTest. Yang
     * dijaga di sini penegakannya pada model: transisi yang ditolak tidak
     * boleh meninggalkan perubahan apa pun di basis data.
     */
    #[Test]
    public function transisi_status_yang_tidak_sah_ditolak_dan_tidak_mengubah_basis_data(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 5]);
        $enrollment = $this->creator()->create($batch, User::factory()->participant()->create());

        try {
            $enrollment->transitionTo(EnrollmentStatus::Completed);
            $this->fail('Transisi dari "menunggu berkas" ke "selesai" seharusnya ditolak.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString($enrollment->registration_number, $exception->getMessage());
        }

        $this->assertSame(
            EnrollmentStatus::PendingDocuments->value,
            DB::table('enrollments')->where('id', $enrollment->id)->value('status'),
        );
    }

    #[Test]
    public function status_akhir_tidak_dapat_dibuka_kembali(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 5]);
        $enrollment = $this->creator()->create($batch, User::factory()->participant()->create());

        $enrollment->transitionTo(EnrollmentStatus::Cancelled);

        $this->expectException(LogicException::class);
        $enrollment->transitionTo(EnrollmentStatus::PendingPayment);
    }

    #[Test]
    public function pendaftaran_yang_dibatalkan_melepaskan_kursinya(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 1]);

        $first = $this->creator()->create($batch, User::factory()->participant()->create());
        $first->update(['status' => EnrollmentStatus::Cancelled]);

        $second = $this->creator()->create($batch, User::factory()->participant()->create());

        $this->assertSame(EnrollmentStatus::PendingDocuments, $second->status);
    }

    #[Test]
    public function peserta_tidak_dapat_mendaftar_dua_kali_di_batch_yang_sama(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 10]);
        $participant = User::factory()->participant()->create();

        $this->creator()->create($batch, $participant);

        $this->expectException(AlreadyEnrolled::class);
        $this->creator()->create($batch, $participant);
    }

    #[Test]
    public function batch_yang_belum_dibuka_menolak_pendaftaran(): void
    {
        $batch = Batch::factory()->draft()->create();

        $this->expectException(SeatUnavailable::class);
        $this->creator()->create($batch, User::factory()->participant()->create());
    }

    #[Test]
    public function batch_yang_pendaftarannya_sudah_ditutup_menolak_pendaftaran(): void
    {
        $batch = Batch::factory()->create([
            'status' => BatchStatus::Open,
            'registration_closes_at' => now()->subDay(),
        ]);

        $this->expectException(SeatUnavailable::class);
        $this->creator()->create($batch, User::factory()->participant()->create());
    }

    #[Test]
    public function staf_tetap_dapat_mendaftarkan_peserta_meski_pendaftaran_ditutup(): void
    {
        $batch = Batch::factory()->create([
            'status' => BatchStatus::Open,
            'quota' => 1,
            'registration_closes_at' => now()->subDay(),
        ]);

        $this->creator()->create($batch, User::factory()->participant()->create(), [
            'source' => EnrollmentSource::Manual,
        ]);

        // Dan juga boleh melampaui kuota bila memang diputuskan staf.
        $extra = $this->creator()->create($batch, User::factory()->participant()->create(), [
            'source' => EnrollmentSource::Manual,
        ]);

        $this->assertSame(EnrollmentSource::Manual, $extra->source);
        $this->assertSame(2, Enrollment::where('batch_id', $batch->id)->count());
    }

    #[Test]
    public function nomor_pendaftaran_berurutan_dan_unik(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'quota' => 5]);

        $numbers = collect(range(1, 3))
            ->map(fn (): string => $this->creator()
                ->create($batch, User::factory()->participant()->create())
                ->registration_number)
            ->all();

        $year = now()->year;

        $this->assertSame([
            "REG-{$year}-000001",
            "REG-{$year}-000002",
            "REG-{$year}-000003",
        ], $numbers);
    }

    #[Test]
    public function diskon_mengurangi_total_tagihan(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open, 'price' => 5_000_000]);

        $enrollment = $this->creator()->create($batch, User::factory()->participant()->create(), [
            'discount_amount' => 500_000,
            'discount_note' => 'Diskon grup',
        ]);

        $this->assertSame('4500000.00', $enrollment->total_amount);
    }
}
