<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Sesi (pertemuan) sebuah batch.
 *
 * Presensi dicatat per sesi, dan `CertificateEligibility` melewati
 * pemeriksaan kehadiran ketika batchnya tidak punya sesi sama sekali.
 * Artinya batch tanpa sesi bukan sekadar kosong: sertifikatnya terbit
 * tanpa kehadiran siapa pun pernah diperiksa.
 */
class SesiBatchTest extends TestCase
{
    use RefreshDatabase;

    private function batch(): Batch
    {
        return Batch::factory()->create([
            'start_date' => '2027-03-01',
            'end_date' => '2027-03-04',
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return [
            'title' => 'Hari ke-1',
            'session_date' => '2027-03-01',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'type' => 'teori',
            ...$ganti,
        ];
    }

    #[Test]
    public function staf_menambahkan_sesi_pada_sebuah_batch(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.sessions.store', $batch), $this->isian())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('batch_sessions', [
            'batch_id' => $batch->id,
            'title' => 'Hari ke-1',
        ]);
    }

    /**
     * Sesi di luar rentang batch tetap menambah pembagi persentase
     * kehadiran, sehingga satu salah ketik tahun menjatuhkan kehadiran
     * seluruh peserta batch itu di bawah ambang.
     */
    #[Test]
    public function sesi_di_luar_rentang_tanggal_batch_ditolak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.sessions.store', $batch), $this->isian([
                'session_date' => '2028-03-01',
            ]))
            ->assertSessionHasErrors('session_date');

        $this->assertDatabaseCount('batch_sessions', 0);
    }

    /**
     * Pengajar yang tidak ditugaskan pada batch ini tidak akan dapat
     * membuka sesinya — seluruh halaman mentor menyaring lewat
     * `batch_mentors` — sehingga sesi yang ditautkan kepadanya adalah
     * sesi yang tidak dapat dipresensi siapa pun.
     */
    #[Test]
    public function pengajar_yang_tidak_ditugaskan_pada_batch_ditolak(): void
    {
        $batch = $this->batch();
        $asing = User::factory()->mentor()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.sessions.store', $batch), $this->isian([
                'mentor_id' => $asing->id,
            ]))
            ->assertSessionHasErrors('mentor_id');

        $batch->mentors()->attach($asing->id, ['role' => 'lead']);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.sessions.store', $batch), $this->isian([
                'mentor_id' => $asing->id,
            ]))
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function pembuatan_otomatis_menghasilkan_satu_sesi_per_hari_batch(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.sessions.generate', $batch), [
                'start_time' => '08:00',
                'end_time' => '16:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_sessions', 4);

        $tanggal = BatchSession::orderBy('session_date')
            ->pluck('session_date')
            ->map(fn ($satu): string => $satu->toDateString())
            ->all();

        $this->assertSame(
            ['2027-03-01', '2027-03-02', '2027-03-03', '2027-03-04'],
            $tanggal,
        );
    }

    /**
     * Hanya hari yang masih kosong yang diisi. Tanpa penjagaan ini,
     * menekan tombolnya dua kali menggandakan seluruh sesi — dan setiap
     * sesi gandaan itu menambah pembagi persentase kehadiran.
     */
    #[Test]
    public function pembuatan_otomatis_tidak_menggandakan_hari_yang_sudah_terisi(): void
    {
        $batch = $this->batch();
        $staf = User::factory()->staff()->create();

        $this->actingAs($staf)->post(route('admin.sessions.generate', $batch), [
            'start_time' => '08:00', 'end_time' => '16:00',
        ]);
        $this->actingAs($staf)->post(route('admin.sessions.generate', $batch), [
            'start_time' => '08:00', 'end_time' => '16:00',
        ]);

        $this->assertDatabaseCount('batch_sessions', 4);
    }

    /**
     * `attendances.batch_session_id` memakai cascade delete. Menghapus
     * sesinya ikut melenyapkan kehadiran pesertanya diam-diam, dan
     * persentase mereka berubah tanpa ada yang tahu sebabnya.
     */
    #[Test]
    public function sesi_yang_sudah_punya_presensi_tidak_dapat_dihapus(): void
    {
        $batch = $this->batch();
        $sesi = BatchSession::factory()->create([
            'batch_id' => $batch->id,
            'session_date' => '2027-03-01',
        ]);
        $pendaftaran = Enrollment::factory()->create(['batch_id' => $batch->id]);

        Attendance::create([
            'batch_session_id' => $sesi->id,
            'enrollment_id' => $pendaftaran->id,
            'status' => AttendanceStatus::Present,
            'method' => 'manual',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.sessions.destroy', $sesi))
            ->assertSessionHasErrors('session');

        $this->assertDatabaseHas('batch_sessions', ['id' => $sesi->id]);
        $this->assertDatabaseCount('attendances', 1);
    }

    #[Test]
    public function sesi_tanpa_presensi_dapat_dihapus(): void
    {
        $batch = $this->batch();
        $sesi = BatchSession::factory()->create([
            'batch_id' => $batch->id,
            'session_date' => '2027-03-01',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.sessions.destroy', $sesi))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('batch_sessions', ['id' => $sesi->id]);
    }

    #[Test]
    public function peserta_tidak_dapat_menyentuh_halaman_sesi(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.sessions.index', $batch))
            ->assertForbidden();
    }
}
