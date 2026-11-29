<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\VideoProvider;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penyusun isi kelas: modul, pelajaran, dan urutannya.
 */
class CourseBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    // --- Akses --------------------------------------------------------------

    #[Test]
    public function peserta_tidak_dapat_membuka_penyusun(): void
    {
        $course = Course::factory()->create();

        $this->actingAs(User::factory()->participant()->create())
            ->get("/admin/kelas/{$course->id}/susun")
            ->assertForbidden();
    }

    #[Test]
    public function staf_dapat_membuka_penyusun(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->staff())
            ->get("/admin/kelas/{$course->id}/susun")
            ->assertOk();
    }

    // --- Modul --------------------------------------------------------------

    #[Test]
    public function modul_baru_diletakkan_di_urutan_terakhir(): void
    {
        $course = Course::factory()->create();
        CourseModule::factory()->create(['course_id' => $course->id, 'sort_order' => 4]);

        $this->actingAs($this->staff())
            ->post("/admin/kelas/{$course->id}/modul", ['title' => 'Modul Kedua'])
            ->assertSessionHasNoErrors();

        $this->assertSame(5, CourseModule::where('title', 'Modul Kedua')->value('sort_order'));
    }

    #[Test]
    public function menghapus_modul_ikut_menghapus_pelajarannya(): void
    {
        $module = CourseModule::factory()->create();
        Lesson::factory()->count(2)->create(['course_module_id' => $module->id]);

        $this->actingAs($this->staff())
            ->delete("/admin/kelas/modul/{$module->id}")
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Lesson::count());
    }

    // --- Pelajaran ----------------------------------------------------------

    #[Test]
    public function staf_dapat_menambah_pelajaran_teks(): void
    {
        $module = CourseModule::factory()->create();

        $this->actingAs($this->staff())
            ->post("/admin/kelas/modul/{$module->id}/pelajaran", [
                'title' => 'Pengantar K3',
                'slug' => 'pengantar-k3',
                'type' => LessonType::Text->value,
                'content' => '<p>Isi pelajaran.</p>',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('pengantar-k3', Lesson::firstOrFail()->slug);
    }

    #[Test]
    public function pelajaran_teks_tanpa_isi_ditolak(): void
    {
        $module = CourseModule::factory()->create();

        $this->actingAs($this->staff())
            ->post("/admin/kelas/modul/{$module->id}/pelajaran", [
                'title' => 'Kosong',
                'slug' => 'kosong',
                'type' => LessonType::Text->value,
            ])
            ->assertSessionHasErrors('content');
    }

    /**
     * URL pelajaran berbentuk /kelas/{course}/{lesson}, sehingga dua
     * pelajaran berslug sama di satu course akan saling menutupi meski
     * berada di modul berbeda. Indeks unik basis data hanya menjamin
     * tingkat modul — lihat migrasinya.
     */
    #[Test]
    public function slug_pelajaran_wajib_unik_untuk_seluruh_course(): void
    {
        $course = Course::factory()->create();
        $satu = CourseModule::factory()->create(['course_id' => $course->id]);
        $dua = CourseModule::factory()->create(['course_id' => $course->id]);

        Lesson::factory()->create(['course_module_id' => $satu->id, 'slug' => 'pengantar']);

        $this->actingAs($this->staff())
            ->post("/admin/kelas/modul/{$dua->id}/pelajaran", [
                'title' => 'Pengantar',
                'slug' => 'pengantar',
                'type' => LessonType::Text->value,
                'content' => 'Isi.',
            ])
            ->assertSessionHasErrors('slug');
    }

    #[Test]
    public function slug_yang_sama_boleh_dipakai_di_kelas_berbeda(): void
    {
        Lesson::factory()->create(['slug' => 'pengantar']);
        $lain = CourseModule::factory()->create();

        $this->actingAs($this->staff())
            ->post("/admin/kelas/modul/{$lain->id}/pelajaran", [
                'title' => 'Pengantar',
                'slug' => 'pengantar',
                'type' => LessonType::Text->value,
                'content' => 'Isi.',
            ])
            ->assertSessionHasNoErrors();
    }

    /**
     * Pemutar di sisi peserta memilih tampilannya dari kolom yang terisi,
     * bukan hanya dari tipenya. Sisa kolom tipe lama membuatnya salah
     * tampil.
     */
    #[Test]
    public function mengubah_tipe_pelajaran_mengosongkan_kolom_tipe_lama(): void
    {
        $lesson = Lesson::factory()->video()->create();

        $this->actingAs($this->staff())
            ->put("/admin/kelas/pelajaran/{$lesson->id}", [
                'title' => $lesson->title,
                'slug' => $lesson->slug,
                'type' => LessonType::Text->value,
                'content' => '<p>Sekarang teks.</p>',
            ])
            ->assertSessionHasNoErrors();

        $lesson->refresh();

        $this->assertNull($lesson->video_url);
        $this->assertNull($lesson->video_provider);
        $this->assertSame('<p>Sekarang teks.</p>', $lesson->content);
    }

    #[Test]
    public function pelajaran_video_youtube_wajib_punya_tautan(): void
    {
        $module = CourseModule::factory()->create();

        $this->actingAs($this->staff())
            ->post("/admin/kelas/modul/{$module->id}/pelajaran", [
                'title' => 'Video',
                'slug' => 'video',
                'type' => LessonType::Video->value,
                'video_provider' => VideoProvider::Youtube->value,
            ])
            ->assertSessionHasErrors('video_url');
    }

    // --- Urutan -------------------------------------------------------------

    #[Test]
    public function urutan_modul_dan_pelajaran_tersimpan(): void
    {
        $course = Course::factory()->create();
        $a = CourseModule::factory()->create(['course_id' => $course->id, 'sort_order' => 0]);
        $b = CourseModule::factory()->create(['course_id' => $course->id, 'sort_order' => 1]);
        $satu = Lesson::factory()->create(['course_module_id' => $a->id, 'sort_order' => 0]);
        $dua = Lesson::factory()->create(['course_module_id' => $a->id, 'sort_order' => 1]);

        $this->actingAs($this->staff())
            ->put("/admin/kelas/{$course->id}/urutan", [
                'modules' => [
                    ['id' => $b->id, 'lessons' => []],
                    ['id' => $a->id, 'lessons' => [$dua->id, $satu->id]],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $b->fresh()?->sort_order);
        $this->assertSame(1, $a->fresh()?->sort_order);
        $this->assertSame(0, $dua->fresh()?->sort_order);
        $this->assertSame(1, $satu->fresh()?->sort_order);
    }

    #[Test]
    public function pelajaran_dapat_dipindahkan_antar_modul(): void
    {
        $course = Course::factory()->create();
        $a = CourseModule::factory()->create(['course_id' => $course->id]);
        $b = CourseModule::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['course_module_id' => $a->id]);

        $this->actingAs($this->staff())
            ->put("/admin/kelas/{$course->id}/urutan", [
                'modules' => [
                    ['id' => $a->id, 'lessons' => []],
                    ['id' => $b->id, 'lessons' => [$lesson->id]],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($b->id, $lesson->fresh()?->course_module_id);
    }

    /**
     * Susunan yang dikirim bisa saja memuat id milik kelas lain. Tanpa
     * penjagaan, permintaan yang sah secara bentuk akan menarik modul atau
     * pelajaran orang lain ke dalam kelas ini.
     */
    #[Test]
    public function susunan_menolak_modul_milik_kelas_lain(): void
    {
        $course = Course::factory()->create();
        $asing = CourseModule::factory()->create();

        $this->actingAs($this->staff())
            ->put("/admin/kelas/{$course->id}/urutan", [
                'modules' => [['id' => $asing->id, 'lessons' => []]],
            ])
            ->assertSessionHasErrors('modules');

        $this->assertSame($asing->course_id, $asing->fresh()?->course_id);
    }

    #[Test]
    public function susunan_menolak_pelajaran_milik_kelas_lain(): void
    {
        $course = Course::factory()->create();
        $module = CourseModule::factory()->create(['course_id' => $course->id]);
        $asing = Lesson::factory()->create();

        $this->actingAs($this->staff())
            ->put("/admin/kelas/{$course->id}/urutan", [
                'modules' => [['id' => $module->id, 'lessons' => [$asing->id]]],
            ])
            ->assertSessionHasErrors('modules');

        $this->assertNotSame($module->id, $asing->fresh()?->course_module_id);
    }
}
