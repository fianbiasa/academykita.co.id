<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Learning\Actions\RecordLessonProgress;
use App\Modules\Learning\Enums\LessonProgressStatus;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Services\CourseAccess;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pelacakan progres dan aturan akses pelajaran.
 */
class CourseProgressTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Course, 1: list<Lesson>}
     */
    private function courseWithLessons(int $count, bool $sequential = false): array
    {
        $course = Course::factory()->create(['requires_sequential' => $sequential]);
        $module = CourseModule::factory()->create(['course_id' => $course->id]);

        $lessons = [];

        for ($i = 0; $i < $count; $i++) {
            $lessons[] = Lesson::factory()->create([
                'course_module_id' => $module->id,
                'sort_order' => $i,
                'slug' => "pelajaran-{$i}",
            ]);
        }

        return [$course, $lessons];
    }

    private function accessFor(Course $course, ?User $user = null): CourseEnrollment
    {
        return CourseEnrollment::factory()->create([
            'course_id' => $course->id,
            'user_id' => ($user ?? User::factory()->participant()->create())->id,
            'started_at' => null,
        ]);
    }

    private function record(CourseEnrollment $access, Lesson $lesson, bool $completed = true, ?int $position = null): void
    {
        app(RecordLessonProgress::class)->handle($access, $lesson, $position, $completed);
    }

    // --- Perhitungan progres ------------------------------------------------

    #[Test]
    public function menyelesaikan_separuh_pelajaran_menghasilkan_lima_puluh_persen(): void
    {
        [$course, $lessons] = $this->courseWithLessons(2);
        $access = $this->accessFor($course);

        $this->record($access, $lessons[0]);

        $this->assertSame(50, $access->fresh()?->progress_percent);
    }

    #[Test]
    public function menyelesaikan_semuanya_menandai_kelas_selesai(): void
    {
        [$course, $lessons] = $this->courseWithLessons(2);
        $access = $this->accessFor($course);

        $this->record($access, $lessons[0]);
        $this->record($access, $lessons[1]);

        $access->refresh();

        $this->assertSame(100, $access->progress_percent);
        $this->assertNotNull($access->completed_at);
    }

    /**
     * Menambah pelajaran ke kelas yang sudah diselesaikan peserta lama
     * menurunkan persentasenya. Itu wajar — materinya memang bertambah —
     * tetapi tidak boleh mencabut penyelesaian yang sudah terjadi, karena
     * sertifikat dapat bergantung padanya.
     */
    #[Test]
    public function menambah_pelajaran_baru_tidak_mencabut_penyelesaian_lama(): void
    {
        [$course, $lessons] = $this->courseWithLessons(1);
        $access = $this->accessFor($course);

        $this->record($access, $lessons[0]);
        $selesaiPada = $access->fresh()?->completed_at;

        Lesson::factory()->create([
            'course_module_id' => $lessons[0]->course_module_id,
            'sort_order' => 1,
            'slug' => 'pelajaran-baru',
        ]);

        $this->record($access, $lessons[0]);

        $access->refresh();

        $this->assertSame(50, $access->progress_percent);
        $this->assertEquals($selesaiPada, $access->completed_at);
    }

    #[Test]
    public function kelas_tanpa_pelajaran_berprogres_nol(): void
    {
        $course = Course::factory()->create();
        $access = $this->accessFor($course);

        $this->assertSame(0, $access->fresh()?->progress_percent);
    }

    // --- Catatan progres per pelajaran --------------------------------------

    /**
     * Membuka ulang pelajaran untuk menyegarkan ingatan tidak boleh
     * mengembalikannya ke "sedang dipelajari" — pada mode berurutan, itu
     * akan mengunci kembali seluruh pelajaran sesudahnya.
     */
    #[Test]
    public function membuka_ulang_pelajaran_yang_selesai_tidak_membatalkannya(): void
    {
        [$course, $lessons] = $this->courseWithLessons(1);
        $access = $this->accessFor($course);

        $this->record($access, $lessons[0]);
        $this->record($access, $lessons[0], completed: false, position: 10);

        $progress = LessonProgress::firstOrFail();

        $this->assertSame(LessonProgressStatus::Completed, $progress->status);
    }

    /**
     * Memundurkan video tidak boleh terbaca sebagai berkurangnya materi
     * yang sudah ditonton.
     */
    #[Test]
    public function memundurkan_video_tidak_mengurangi_titik_terjauh(): void
    {
        [$course, $lessons] = $this->courseWithLessons(1);
        $access = $this->accessFor($course);

        $this->record($access, $lessons[0], completed: false, position: 300);
        $this->record($access, $lessons[0], completed: false, position: 42);

        $progress = LessonProgress::firstOrFail();

        $this->assertSame(42, $progress->last_position_seconds);
        $this->assertSame(300, $progress->seconds_watched);
    }

    #[Test]
    public function progres_pertama_menandai_kapan_peserta_mulai_belajar(): void
    {
        [$course, $lessons] = $this->courseWithLessons(1);
        $access = $this->accessFor($course);

        $this->assertNull($access->started_at);

        $this->record($access, $lessons[0], completed: false, position: 5);

        $this->assertNotNull($access->fresh()?->started_at);
    }

    // --- Akses kelas --------------------------------------------------------

    #[Test]
    public function peserta_tanpa_akses_tidak_dapat_membuka_kelas(): void
    {
        [$course] = $this->courseWithLessons(1);

        $this->assertFalse(app(CourseAccess::class)->canViewCourse(
            User::factory()->participant()->create(),
            $course,
        ));
    }

    #[Test]
    public function akses_yang_kedaluwarsa_ditolak(): void
    {
        [$course] = $this->courseWithLessons(1);
        $user = User::factory()->participant()->create();

        CourseEnrollment::factory()->expired()->create([
            'course_id' => $course->id,
            'user_id' => $user->id,
        ]);

        $this->assertFalse(app(CourseAccess::class)->canViewCourse($user, $course));
    }

    #[Test]
    public function kelas_yang_belum_terbit_tidak_dapat_dibuka_meski_punya_akses(): void
    {
        $course = Course::factory()->unpublished()->create();
        $access = $this->accessFor($course);

        $this->assertFalse(app(CourseAccess::class)->canViewCourse(
            $access->user()->firstOrFail(),
            $course,
        ));
    }

    #[Test]
    public function pelajaran_pratinjau_terbuka_bagi_tamu(): void
    {
        [$course] = $this->courseWithLessons(1);
        $lesson = Lesson::factory()->preview()->create([
            'course_module_id' => CourseModule::where('course_id', $course->id)->value('id'),
            'slug' => 'cuplikan',
        ]);

        $this->assertTrue(app(CourseAccess::class)->canViewLesson(null, $lesson));
    }

    // --- Mode berurutan -----------------------------------------------------

    #[Test]
    public function pada_mode_berurutan_pelajaran_kedua_terkunci_sebelum_yang_pertama_selesai(): void
    {
        [$course, $lessons] = $this->courseWithLessons(3, sequential: true);
        $access = $this->accessFor($course);
        $user = $access->user()->firstOrFail();

        $terkunci = app(CourseAccess::class)->lockedLessonIds($user, $course);

        $this->assertSame([$lessons[1]->id, $lessons[2]->id], $terkunci);
        $this->assertTrue(app(CourseAccess::class)->canViewLesson($user, $lessons[0]));
        $this->assertFalse(app(CourseAccess::class)->canViewLesson($user, $lessons[1]));
    }

    #[Test]
    public function menyelesaikan_pelajaran_membuka_satu_pelajaran_berikutnya(): void
    {
        [$course, $lessons] = $this->courseWithLessons(3, sequential: true);
        $access = $this->accessFor($course);
        $user = $access->user()->firstOrFail();

        $this->record($access, $lessons[0]);

        $this->assertSame([$lessons[2]->id], app(CourseAccess::class)->lockedLessonIds($user, $course));
        $this->assertTrue(app(CourseAccess::class)->canViewLesson($user, $lessons[1]));
    }

    #[Test]
    public function tanpa_mode_berurutan_seluruh_pelajaran_terbuka(): void
    {
        [$course, $lessons] = $this->courseWithLessons(3);
        $access = $this->accessFor($course);
        $user = $access->user()->firstOrFail();

        $this->assertSame([], app(CourseAccess::class)->lockedLessonIds($user, $course));
        $this->assertTrue(app(CourseAccess::class)->canViewLesson($user, $lessons[2]));
    }
}
