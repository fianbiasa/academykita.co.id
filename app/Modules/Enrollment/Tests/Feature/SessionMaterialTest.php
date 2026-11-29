<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Materi sesi dan rekap kehadiran di sisi peserta.
 *
 * Mentor sudah dapat mengunggah materi sejak awal F3, tetapi tidak ada
 * jalur yang menyajikannya kepada peserta — berkasnya tersimpan dan tidak
 * pernah sampai ke siapa pun.
 */
class SessionMaterialTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Enrollment, 1: BatchSession}
     */
    private function enrolledSession(): array
    {
        Storage::fake('private');

        $enrollment = Enrollment::factory()->create(['status' => EnrollmentStatus::Verified]);

        $session = BatchSession::factory()->create([
            'batch_id' => $enrollment->batch_id,
            'material_path' => 'sesi/materi/contoh.pdf',
        ]);

        Storage::disk('private')->put('sesi/materi/contoh.pdf', '%PDF-1.4 contoh');

        return [$enrollment, $session];
    }

    #[Test]
    public function peserta_batch_dapat_mengunduh_materi_sesi(): void
    {
        [$enrollment, $session] = $this->enrolledSession();

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get("/peserta/sesi/{$session->id}/materi")
            ->assertOk();
    }

    #[Test]
    public function peserta_batch_lain_tidak_dapat_mengunduh_materinya(): void
    {
        [, $session] = $this->enrolledSession();

        $this->actingAs(User::factory()->participant()->create())
            ->get("/peserta/sesi/{$session->id}/materi")
            ->assertForbidden();
    }

    /**
     * Pendaftaran yang belum terverifikasi belum menjadi peserta.
     */
    #[Test]
    public function pendaftaran_yang_belum_terverifikasi_belum_boleh_mengunduh(): void
    {
        [$enrollment, $session] = $this->enrolledSession();
        $enrollment->update(['status' => EnrollmentStatus::PendingPayment]);

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get("/peserta/sesi/{$session->id}/materi")
            ->assertForbidden();
    }

    #[Test]
    public function sesi_tanpa_materi_menjawab_tidak_ditemukan(): void
    {
        [$enrollment] = $this->enrolledSession();

        $kosong = BatchSession::factory()->create(['batch_id' => $enrollment->batch_id]);

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get("/peserta/sesi/{$kosong->id}/materi")
            ->assertNotFound();
    }

    #[Test]
    public function halaman_pendaftaran_menampilkan_sesi_dan_rekap_kehadiran(): void
    {
        [$enrollment, $session] = $this->enrolledSession();

        Attendance::create([
            'batch_session_id' => $session->id,
            'enrollment_id' => $enrollment->id,
            'status' => AttendanceStatus::Present,
        ]);

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get("/peserta/pendaftaran/{$enrollment->registration_number}")
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('enrollment.sessions.0.title', $session->title)
                ->where('enrollment.sessions.0.hasMaterial', true)
                ->where('enrollment.sessions.0.attendanceLabel', 'Hadir')
                ->where('enrollment.attendance.percent', 100),
            );
    }
}
