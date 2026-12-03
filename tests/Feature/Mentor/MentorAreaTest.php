<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Mentor;

use App\Modules\Enrollment\Enums\AttendanceMethod;
use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Area mentor: batch tugasnya, presensi, dan materi sesi.
 */
class MentorAreaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Batch, 2: BatchSession, 3: Enrollment}
     */
    private function assignedBatch(): array
    {
        $mentor = User::factory()->mentor()->create();
        $batch = Batch::factory()->create();
        $batch->mentors()->attach($mentor->id);

        $session = BatchSession::factory()->create(['batch_id' => $batch->id]);

        $enrollment = Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'status' => EnrollmentStatus::Verified,
        ]);

        return [$mentor, $batch, $session, $enrollment];
    }

    // --- Batas akses --------------------------------------------------------

    #[Test]
    public function mentor_dapat_membuka_batch_yang_ditugaskan_kepadanya(): void
    {
        [$mentor, $batch] = $this->assignedBatch();

        $this->actingAs($mentor)->get("/mentor/batch/{$batch->id}")->assertOk();
    }

    /**
     * Tanpa penjagaan ini, menebak id batch cukup untuk melihat nama dan
     * kontak peserta batch lain.
     */
    #[Test]
    public function mentor_tidak_dapat_membuka_batch_yang_bukan_tugasnya(): void
    {
        [$mentor] = $this->assignedBatch();
        $asing = Batch::factory()->create();

        $this->actingAs($mentor)->get("/mentor/batch/{$asing->id}")->assertForbidden();
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_area_mentor(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get('/mentor')
            ->assertForbidden();
    }

    #[Test]
    public function daftar_batch_mentor_hanya_memuat_tugasnya(): void
    {
        [$mentor, $batch] = $this->assignedBatch();
        $asing = Batch::factory()->create();

        $this->actingAs($mentor)
            ->get('/mentor/batch')
            ->assertOk()
            ->assertSee($batch->code)
            ->assertDontSee($asing->code);
    }

    /**
     * Mentor mengajar; tagihan peserta bukan urusannya. Mengirimkannya ke
     * klien berarti siapa pun yang membuka alat pengembang dapat membacanya.
     */
    #[Test]
    public function data_pembayaran_peserta_tidak_dikirim_ke_area_mentor(): void
    {
        [$mentor, $batch, , $enrollment] = $this->assignedBatch();

        $html = (string) $this->actingAs($mentor)
            ->get("/mentor/batch/{$batch->id}")
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('total_amount', $html);
        $this->assertStringNotContainsString((string) $enrollment->total_amount, $html);
    }

    // --- Presensi -----------------------------------------------------------

    #[Test]
    public function mentor_dapat_mencatat_presensi_massal(): void
    {
        [$mentor, , $session, $enrollment] = $this->assignedBatch();

        $this->actingAs($mentor)
            ->post("/mentor/sesi/{$session->id}/presensi", [
                'attendance' => [
                    $enrollment->id => ['status' => AttendanceStatus::Late->value, 'note' => 'Macet'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $record = Attendance::firstOrFail();

        $this->assertSame(AttendanceStatus::Late, $record->status);
        $this->assertSame('Macet', $record->note);
        $this->assertSame($mentor->id, $record->recorded_by);
    }

    /**
     * Satu id asing di dalam payload akan mencatatkan kehadiran peserta
     * batch lain — permintaannya sah secara bentuk.
     */
    #[Test]
    public function presensi_menolak_peserta_dari_batch_lain(): void
    {
        [$mentor, , $session] = $this->assignedBatch();
        $asing = Enrollment::factory()->create();

        $this->actingAs($mentor)
            ->post("/mentor/sesi/{$session->id}/presensi", [
                'attendance' => [$asing->id => ['status' => AttendanceStatus::Present->value]],
            ])
            ->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::count());
    }

    #[Test]
    public function mencatat_presensi_dua_kali_memperbarui_bukan_menggandakan(): void
    {
        [$mentor, , $session, $enrollment] = $this->assignedBatch();

        foreach ([AttendanceStatus::Absent, AttendanceStatus::Present] as $status) {
            $this->actingAs($mentor)->post("/mentor/sesi/{$session->id}/presensi", [
                'attendance' => [$enrollment->id => ['status' => $status->value]],
            ]);
        }

        $this->assertSame(1, Attendance::count());
        $this->assertSame(AttendanceStatus::Present, Attendance::firstOrFail()->status);
    }

    // --- Check-in QR --------------------------------------------------------

    #[Test]
    public function peserta_dapat_check_in_lewat_tautan_bertanda_tangan(): void
    {
        [, , $session, $enrollment] = $this->assignedBatch();

        $url = URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            now()->addHours(4),
            ['session' => $session->id],
        );

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get($url)
            ->assertRedirect();

        $record = Attendance::firstOrFail();

        $this->assertSame(AttendanceStatus::Present, $record->status);
        $this->assertSame(AttendanceMethod::Qr, $record->method);
    }

    /**
     * Tautan tanpa tanda tangan tetap tidak mencatat apa pun — tetapi
     * jawabannya kini sebuah penjelasan, bukan halaman 403 polos.
     *
     * Peserta yang memindai QR sesi kemarin memegang tanda tangan yang
     * memang sudah mati, dan yang ia lihat dulu hanyalah "403": tidak
     * satu kata pun tentang apa yang salah. Yang sampai ke pengelola
     * karenanya adalah laporan "scan absen error".
     */
    #[Test]
    public function tautan_check_in_tanpa_tanda_tangan_ditolak(): void
    {
        [, , $session, $enrollment] = $this->assignedBatch();

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get("/peserta/presensi/{$session->id}")
            ->assertRedirect(route('peserta.enrollments.index'))
            ->assertSessionHasErrors('checkin');

        $this->assertDatabaseCount('attendances', 0);
    }

    #[Test]
    public function tautan_check_in_yang_kedaluwarsa_menjelaskan_sebabnya(): void
    {
        [, , $session, $enrollment] = $this->assignedBatch();

        $url = URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            now()->subMinute(),
            ['session' => $session->id],
        );

        $this->actingAs($enrollment->participant()->firstOrFail())
            ->get($url)
            ->assertRedirect(route('peserta.enrollments.index'))
            ->assertSessionHasErrors('checkin');

        $this->assertDatabaseCount('attendances', 0);
    }

    /**
     * QR sesi yang harinya sudah lewat tidak boleh dirender sama sekali.
     *
     * Gambarnya dulu tetap tampil lengkap dan meyakinkan atas tautan
     * yang tanda tangannya sudah mati sejak tengah malam: mentor
     * menampilkannya, peserta memindainya, dan satu-satunya pihak yang
     * tahu tautan itu kedaluwarsa adalah kode yang menolaknya.
     */
    #[Test]
    public function qr_sesi_yang_sudah_lewat_tidak_dirender(): void
    {
        [$mentor, $batch] = $this->assignedBatch();

        $kemarin = BatchSession::factory()->create([
            'batch_id' => $batch->id,
            'session_date' => now()->subDay(),
        ]);

        $this->actingAs($mentor)
            ->get(route('mentor.sessions.qr', $kemarin))
            ->assertGone();
    }

    #[Test]
    public function qr_sesi_hari_ini_tetap_dirender(): void
    {
        [$mentor, $batch] = $this->assignedBatch();

        $hariIni = BatchSession::factory()->create([
            'batch_id' => $batch->id,
            'session_date' => now(),
        ]);

        $this->actingAs($mentor)
            ->get(route('mentor.sessions.qr', $hariIni))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    /**
     * Presensi massal mengirimkan SELURUH peserta pada tiap
     * penyimpanan, termasuk yang tidak disentuh mentor. Menulis ulang
     * semuanya sebagai `manual` menghapus jejak peserta yang sudah
     * memindai QR-nya sendiri — keluhan "peserta yang sudah scan tidak
     * terdeteksi untuk absen".
     */
    #[Test]
    public function menyimpan_presensi_tidak_menghapus_jejak_pemindaian_qr(): void
    {
        [$mentor, , $session, $enrollment] = $this->assignedBatch();

        Attendance::create([
            'batch_session_id' => $session->id,
            'enrollment_id' => $enrollment->id,
            'status' => AttendanceStatus::Present,
            'method' => AttendanceMethod::Qr,
            'checked_in_at' => now()->subHour(),
        ]);

        $this->actingAs($mentor)->post(route('mentor.sessions.attendance', $session), [
            'attendance' => [$enrollment->id => ['status' => AttendanceStatus::Present->value]],
        ]);

        $this->assertSame(AttendanceMethod::Qr, Attendance::firstOrFail()->method);
    }

    /**
     * Mentor yang benar-benar MENGUBAH status tetap menimpanya:
     * pengamatan langsung mengalahkan pemindaian.
     */
    #[Test]
    public function mengubah_status_peserta_yang_memindai_tetap_menjadi_catatan_mentor(): void
    {
        [$mentor, , $session, $enrollment] = $this->assignedBatch();

        Attendance::create([
            'batch_session_id' => $session->id,
            'enrollment_id' => $enrollment->id,
            'status' => AttendanceStatus::Present,
            'method' => AttendanceMethod::Qr,
            'checked_in_at' => now()->subHour(),
        ]);

        $this->actingAs($mentor)->post(route('mentor.sessions.attendance', $session), [
            'attendance' => [$enrollment->id => ['status' => AttendanceStatus::Late->value]],
        ]);

        $record = Attendance::firstOrFail();

        $this->assertSame(AttendanceStatus::Late, $record->status);
        $this->assertSame(AttendanceMethod::Manual, $record->method);
    }

    /**
     * Catatan manual adalah hasil pengamatan langsung mentor. Pemindaian
     * yang menyusul tidak boleh mengubah "terlambat" menjadi "hadir".
     */
    #[Test]
    public function check_in_tidak_menimpa_catatan_mentor(): void
    {
        [$mentor, , $session, $enrollment] = $this->assignedBatch();

        $this->actingAs($mentor)->post("/mentor/sesi/{$session->id}/presensi", [
            'attendance' => [$enrollment->id => ['status' => AttendanceStatus::Late->value]],
        ]);

        $url = URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            now()->addHours(4),
            ['session' => $session->id],
        );

        $this->actingAs($enrollment->participant()->firstOrFail())->get($url);

        $this->assertSame(AttendanceStatus::Late, Attendance::firstOrFail()->status);
    }

    #[Test]
    public function check_in_oleh_bukan_peserta_batch_ditolak(): void
    {
        [, , $session] = $this->assignedBatch();

        $url = URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            now()->addHours(4),
            ['session' => $session->id],
        );

        $this->actingAs(User::factory()->participant()->create())
            ->get($url)
            ->assertSessionHasErrors('checkin');

        $this->assertSame(0, Attendance::count());
    }
}
