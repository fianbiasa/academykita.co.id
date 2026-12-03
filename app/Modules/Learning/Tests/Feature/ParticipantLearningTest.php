<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonNote;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Kelas online dari sisi peserta.
 */
class ParticipantLearningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Course, 1: list<Lesson>, 2: User, 3: CourseEnrollment}
     */
    private function enrolled(int $lessons = 2, bool $sequential = false): array
    {
        $course = Course::factory()->create(['requires_sequential' => $sequential]);
        $module = CourseModule::factory()->create(['course_id' => $course->id]);
        $user = User::factory()->participant()->create();

        $made = [];

        for ($i = 0; $i < $lessons; $i++) {
            $made[] = Lesson::factory()->create([
                'course_module_id' => $module->id,
                'sort_order' => $i,
                'slug' => "pelajaran-{$i}",
            ]);
        }

        $access = CourseEnrollment::factory()->create([
            'course_id' => $course->id,
            'user_id' => $user->id,
        ]);

        return [$course, $made, $user, $access];
    }

    // --- Kuis di daftar isi -------------------------------------------------

    /**
     * Kuis harus punya jalan masuk dari layar peserta.
     *
     * Sampai 3 Desember 2026 tidak ada satu pun: daftar isi hanya memuat
     * pelajaran, dan halaman pengerjaan hanya terbuka bila alamatnya
     * diketik sendiri. Soal yang sudah disusun mentor tidak pernah
     * terlihat oleh seorang pun.
     */
    #[Test]
    public function kuis_kelas_tampil_di_daftar_isi_peserta(): void
    {
        [$course, , $user] = $this->enrolled();

        $kuis = Quiz::factory()->create([
            'course_id' => $course->id,
            'course_module_id' => null,
            'title' => 'Pasca-Tes K3',
            'is_published' => true,
        ]);
        Question::factory()->create(['quiz_id' => $kuis->id]);

        $this->actingAs($user)
            ->get(route('peserta.courses.show', $course))
            ->assertInertia(fn ($page) => $page
                ->where('course.quizzes.0.id', $kuis->id)
                ->where('course.quizzes.0.title', 'Pasca-Tes K3')
                ->where('course.quizzes.0.questionCount', 1));
    }

    #[Test]
    public function kuis_milik_modul_tampil_di_bawah_modulnya(): void
    {
        [$course, $lessons, $user] = $this->enrolled();

        $kuis = Quiz::factory()->create([
            'course_id' => $course->id,
            'course_module_id' => $lessons[0]->course_module_id,
            'is_published' => true,
        ]);
        Question::factory()->create(['quiz_id' => $kuis->id]);

        $this->actingAs($user)
            ->get(route('peserta.courses.show', $course))
            ->assertInertia(fn ($page) => $page
                ->where('course.modules.0.quizzes.0.id', $kuis->id)
                ->where('course.quizzes', []));
    }

    /**
     * Kuis yang belum berisi soal adalah kerangka yang belum selesai
     * disusun mentor. Menawarkannya hanya menghasilkan percobaan
     * bernilai nol atas lembar yang memang kosong.
     */
    #[Test]
    public function kuis_tanpa_soal_tidak_ditawarkan_kepada_peserta(): void
    {
        [$course, , $user] = $this->enrolled();

        Quiz::factory()->create([
            'course_id' => $course->id,
            'course_module_id' => null,
            'is_published' => true,
        ]);

        $this->actingAs($user)
            ->get(route('peserta.courses.show', $course))
            ->assertInertia(fn ($page) => $page->where('course.quizzes', []));
    }

    #[Test]
    public function kuis_yang_belum_terbit_tidak_tampil(): void
    {
        [$course, , $user] = $this->enrolled();

        $kuis = Quiz::factory()->create([
            'course_id' => $course->id,
            'course_module_id' => null,
            'is_published' => false,
        ]);
        Question::factory()->create(['quiz_id' => $kuis->id]);

        $this->actingAs($user)
            ->get(route('peserta.courses.show', $course))
            ->assertInertia(fn ($page) => $page->where('course.quizzes', []));
    }

    // --- Daftar kelas -------------------------------------------------------

    #[Test]
    public function peserta_melihat_kelas_yang_terbuka_untuknya(): void
    {
        [$course, , $user] = $this->enrolled();

        $this->actingAs($user)
            ->get('/peserta/kelas')
            ->assertOk()
            ->assertSee($course->title);
    }

    #[Test]
    public function kelas_milik_peserta_lain_tidak_ikut_terdaftar(): void
    {
        [$course] = $this->enrolled();
        $lain = User::factory()->participant()->create();

        $this->actingAs($lain)
            ->get('/peserta/kelas')
            ->assertOk()
            ->assertDontSee($course->title);
    }

    // --- Keamanan akses -----------------------------------------------------

    /**
     * Tanpa penjagaan ini, menebak slug kelas cukup untuk membuka seluruh
     * materinya tanpa pernah mendaftar.
     */
    #[Test]
    public function peserta_tidak_dapat_membuka_kelas_yang_tidak_diikutinya(): void
    {
        [$course] = $this->enrolled();

        $this->actingAs(User::factory()->participant()->create())
            ->get("/peserta/kelas/{$course->slug}")
            ->assertForbidden();
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_pelajaran_kelas_yang_tidak_diikutinya(): void
    {
        [$course, $lessons] = $this->enrolled();

        $this->actingAs(User::factory()->participant()->create())
            ->get("/peserta/kelas/{$course->slug}/{$lessons[0]->slug}")
            ->assertForbidden();
    }

    /**
     * Slug pelajaran hanya dijamin unik per modul oleh basis data. Mencari
     * slug secara global akan membuat pelajaran milik kelas lain terbuka
     * lewat URL kelas ini, dengan izin yang dihitung dari kelas yang salah.
     */
    #[Test]
    public function pelajaran_dicari_hanya_di_dalam_kelas_pada_url(): void
    {
        [$course, , $user] = $this->enrolled();
        $asing = Lesson::factory()->create(['slug' => 'materi-rahasia']);

        $this->actingAs($user)
            ->get("/peserta/kelas/{$course->slug}/{$asing->slug}")
            ->assertNotFound();
    }

    #[Test]
    public function akses_yang_kedaluwarsa_ditolak(): void
    {
        [$course, , $user, $access] = $this->enrolled();
        $access->update(['access_expires_at' => now()->subDay()]);

        $this->actingAs($user)
            ->get("/peserta/kelas/{$course->slug}")
            ->assertForbidden();
    }

    // --- Mode berurutan -----------------------------------------------------

    #[Test]
    public function pelajaran_yang_masih_terkunci_tidak_dapat_dibuka(): void
    {
        [$course, $lessons, $user] = $this->enrolled(2, sequential: true);

        $this->actingAs($user)
            ->get("/peserta/kelas/{$course->slug}/{$lessons[1]->slug}")
            ->assertForbidden();
    }

    #[Test]
    public function pelajaran_berikutnya_terbuka_setelah_yang_sebelumnya_selesai(): void
    {
        [$course, $lessons, $user] = $this->enrolled(2, sequential: true);

        $this->actingAs($user)
            ->post("/peserta/kelas/pelajaran/{$lessons[0]->id}/progres", ['completed' => '1']);

        $this->actingAs($user)
            ->get("/peserta/kelas/{$course->slug}/{$lessons[1]->slug}")
            ->assertOk();
    }

    // --- Progres ------------------------------------------------------------

    #[Test]
    public function menandai_selesai_menaikkan_progres_kelas(): void
    {
        [, $lessons, $user, $access] = $this->enrolled(2);

        $this->actingAs($user)
            ->post("/peserta/kelas/pelajaran/{$lessons[0]->id}/progres", ['completed' => '1'])
            ->assertRedirect();

        $this->assertSame(50, $access->fresh()?->progress_percent);
    }

    #[Test]
    public function peserta_tidak_dapat_mencatat_progres_pelajaran_orang_lain(): void
    {
        [, $lessons] = $this->enrolled();

        $this->actingAs(User::factory()->participant()->create())
            ->post("/peserta/kelas/pelajaran/{$lessons[0]->id}/progres", ['completed' => '1'])
            ->assertForbidden();
    }

    /**
     * Pelajaran pratinjau terbuka tanpa akses kelas. Mencatat progresnya
     * berarti membuatkan baris akses — pratinjau diam-diam berubah menjadi
     * pendaftaran.
     */
    #[Test]
    public function pratinjau_tidak_membuatkan_akses_kelas(): void
    {
        $lesson = Lesson::factory()->preview()->create();
        $tamu = User::factory()->participant()->create();

        $this->actingAs($tamu)
            ->post("/peserta/kelas/pelajaran/{$lesson->id}/progres", ['completed' => '1'])
            ->assertRedirect();

        $this->assertSame(0, CourseEnrollment::where('user_id', $tamu->id)->count());
    }

    // --- Catatan pribadi ----------------------------------------------------

    #[Test]
    public function peserta_dapat_menyimpan_catatan_pribadi(): void
    {
        [, $lessons, $user] = $this->enrolled();

        $this->actingAs($user)
            ->put("/peserta/kelas/pelajaran/{$lessons[0]->id}/catatan", ['body' => 'Ingat APD.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Ingat APD.', LessonNote::firstOrFail()->body);
    }

    #[Test]
    public function menyimpan_catatan_lagi_menimpa_yang_sebelumnya(): void
    {
        [, $lessons, $user] = $this->enrolled();

        foreach (['Pertama', 'Kedua'] as $isi) {
            $this->actingAs($user)
                ->put("/peserta/kelas/pelajaran/{$lessons[0]->id}/catatan", ['body' => $isi]);
        }

        $this->assertSame(1, LessonNote::count());
        $this->assertSame('Kedua', LessonNote::firstOrFail()->body);
    }

    #[Test]
    public function catatan_peserta_lain_tidak_dapat_ditimpa(): void
    {
        [, $lessons] = $this->enrolled();

        $this->actingAs(User::factory()->participant()->create())
            ->put("/peserta/kelas/pelajaran/{$lessons[0]->id}/catatan", ['body' => 'Sisipan.'])
            ->assertForbidden();

        $this->assertSame(0, LessonNote::count());
    }
}
