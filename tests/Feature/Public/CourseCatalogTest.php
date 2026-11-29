<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Katalog kelas online untuk pengunjung.
 */
class CourseCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function courseWithLesson(bool $preview = false): Lesson
    {
        $course = Course::factory()->create();
        $module = CourseModule::factory()->create(['course_id' => $course->id]);

        return Lesson::factory()
            ->when($preview, fn ($f) => $f->preview())
            ->create(['course_module_id' => $module->id, 'slug' => 'cuplikan']);
    }

    #[Test]
    public function katalog_menampilkan_kelas_yang_terbit(): void
    {
        $course = Course::factory()->create();

        $this->get('/kelas')->assertOk()->assertSee($course->title);
    }

    #[Test]
    public function kelas_yang_belum_terbit_tidak_muncul_di_katalog(): void
    {
        $course = Course::factory()->unpublished()->create();

        $this->get('/kelas')->assertOk()->assertDontSee($course->title);
        $this->get("/kelas/{$course->slug}")->assertNotFound();
    }

    #[Test]
    public function detail_kelas_menampilkan_isinya(): void
    {
        $lesson = $this->courseWithLesson();
        $course = $lesson->module?->course;

        $this->get("/kelas/{$course?->slug}")
            ->assertOk()
            ->assertSee($lesson->title);
    }

    #[Test]
    public function pelajaran_pratinjau_terbuka_tanpa_masuk(): void
    {
        $lesson = $this->courseWithLesson(preview: true);
        $course = $lesson->module?->course;

        $this->get("/kelas/{$course?->slug}/pratinjau/{$lesson->slug}")
            ->assertOk()
            ->assertSee($lesson->title);
    }

    /**
     * Pelajaran biasa dijawab 404, bukan 403. Menolak dengan 403 justru
     * memberitahu bahwa pelajaran itu ada — dan slug-nya benar.
     */
    #[Test]
    public function pelajaran_biasa_tidak_dapat_dibuka_lewat_jalur_pratinjau(): void
    {
        $lesson = $this->courseWithLesson();
        $course = $lesson->module?->course;

        $this->get("/kelas/{$course?->slug}/pratinjau/{$lesson->slug}")
            ->assertNotFound();
    }

    #[Test]
    public function sitemap_memuat_kelas_yang_terbit(): void
    {
        $course = Course::factory()->create();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(url("/kelas/{$course->slug}"), false);
    }

    #[Test]
    public function detail_kelas_mengirim_structured_data_course(): void
    {
        $course = Course::factory()->create();

        $this->get("/kelas/{$course->slug}")
            ->assertOk()
            ->assertSee('"@type":"Course"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }
}
