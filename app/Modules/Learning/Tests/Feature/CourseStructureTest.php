<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Learning\Enums\LessonProgressStatus;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Shared\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Struktur kelas online: course → modul → pelajaran, beserta aksesnya.
 */
class CourseStructureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Urutan materi menentukan alur belajar, dan pada mode berurutan juga
     * menentukan pelajaran mana yang terkunci. Urutannya harus mengikuti
     * modul lebih dulu, baru posisi di dalam modul.
     */
    #[Test]
    public function pelajaran_terurut_mengikuti_modul_lalu_posisinya(): void
    {
        $course = Course::factory()->create();

        $kedua = CourseModule::factory()->create(['course_id' => $course->id, 'sort_order' => 2]);
        $pertama = CourseModule::factory()->create(['course_id' => $course->id, 'sort_order' => 1]);

        Lesson::factory()->create(['course_module_id' => $kedua->id, 'sort_order' => 1, 'title' => 'C']);
        Lesson::factory()->create(['course_module_id' => $pertama->id, 'sort_order' => 2, 'title' => 'B']);
        Lesson::factory()->create(['course_module_id' => $pertama->id, 'sort_order' => 1, 'title' => 'A']);

        $this->assertSame(['A', 'B', 'C'], $course->lessons()->pluck('lessons.title')->all());
    }

    #[Test]
    public function menghapus_course_ikut_menghapus_modul_dan_pelajarannya(): void
    {
        $course = Course::factory()->create();
        $module = CourseModule::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->create(['course_module_id' => $module->id]);

        // forceDelete: soft delete sengaja tidak memicu cascade basis data.
        $course->forceDelete();

        $this->assertSame(0, CourseModule::count());
        $this->assertSame(0, Lesson::count());
    }

    /**
     * Satu peserta hanya boleh punya satu akses per kelas. Tanpa penjagaan
     * ini, pemberian akses yang dijalankan dua kali akan menggandakan
     * barisnya dan progresnya terbelah.
     */
    #[Test]
    public function satu_peserta_hanya_punya_satu_akses_per_kelas(): void
    {
        $course = Course::factory()->create();
        $user = User::factory()->participant()->create();

        CourseEnrollment::factory()->create(['course_id' => $course->id, 'user_id' => $user->id]);

        $this->expectException(QueryException::class);

        CourseEnrollment::factory()->create(['course_id' => $course->id, 'user_id' => $user->id]);
    }

    #[Test]
    public function satu_peserta_hanya_punya_satu_catatan_progres_per_pelajaran(): void
    {
        $akses = CourseEnrollment::factory()->create();
        $lesson = Lesson::factory()->create();

        $baris = [
            'user_id' => $akses->user_id,
            'lesson_id' => $lesson->id,
            'course_enrollment_id' => $akses->id,
            'status' => LessonProgressStatus::InProgress,
        ];

        LessonProgress::create($baris);

        $this->expectException(QueryException::class);

        LessonProgress::create($baris);
    }

    #[Test]
    public function akses_tanpa_masa_berlaku_tidak_pernah_kedaluwarsa(): void
    {
        $akses = CourseEnrollment::factory()->create(['access_expires_at' => null]);

        $this->assertFalse($akses->hasExpired());
        $this->assertSame(1, CourseEnrollment::active()->count());
    }

    #[Test]
    public function akses_yang_lewat_masa_berlakunya_tidak_ikut_scope_active(): void
    {
        $akses = CourseEnrollment::factory()->expired()->create();

        $this->assertTrue($akses->hasExpired());
        $this->assertSame(0, CourseEnrollment::active()->count());
    }

    #[Test]
    public function scope_published_menyaring_kelas_yang_belum_terbit(): void
    {
        Course::factory()->create();
        Course::factory()->unpublished()->create();

        $this->assertSame(1, Course::published()->count());
    }
}
