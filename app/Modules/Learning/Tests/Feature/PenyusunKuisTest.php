<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Learning\Models\Course;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Siapa yang boleh menyusun kuis.
 *
 * Kewenangannya semula ditelusuri semata lewat batch: kelas → skema →
 * batch → pengajarnya. Akibatnya kelas yang skemanya belum punya batch
 * berpengajar — dan kelas mandiri tanpa skema sama sekali — tidak dapat
 * disentuh siapa pun. Kuisnya mustahil disusun, esai yang terlanjur
 * dikerjakan peserta menunggu penilaian selamanya, dan tidak ada pesan
 * apa pun yang menjelaskan: menu kuis sekadar tampak kosong.
 */
class PenyusunKuisTest extends TestCase
{
    use RefreshDatabase;

    private function kelasTanpaPengajar(): Course
    {
        return Course::factory()->create([
            'training_scheme_id' => TrainingScheme::factory()->create()->id,
            'is_published' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function isian(Course $kelas): array
    {
        return [
            'course_id' => $kelas->id,
            'title' => 'Kuis Latihan Dasar',
            'type' => 'quiz',
            'passing_score' => 70,
            'max_attempts' => 3,
        ];
    }

    #[Test]
    public function owner_dapat_menyusun_kuis_untuk_kelas_tanpa_pengajar(): void
    {
        $kelas = $this->kelasTanpaPengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('mentor.quizzes.store'), $this->isian($kelas))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quizzes', [
            'course_id' => $kelas->id,
            'title' => 'Kuis Latihan Dasar',
        ]);
    }

    #[Test]
    public function staf_dapat_menyusun_kuis_dan_membuka_antrean_penilaian(): void
    {
        $kelas = $this->kelasTanpaPengajar();
        $staf = User::factory()->staff()->create();

        $this->actingAs($staf)
            ->post(route('mentor.quizzes.store'), $this->isian($kelas))
            ->assertSessionHasNoErrors();

        $this->actingAs($staf)->get(route('mentor.grading.index'))->assertOk();
    }

    /**
     * Kelas mandiri tanpa skema tidak pernah punya batch, sehingga
     * penelusuran lewat batch tidak akan pernah menemukan pengajarnya.
     */
    #[Test]
    public function kelas_mandiri_tanpa_skema_tetap_dapat_diberi_kuis(): void
    {
        $kelas = Course::factory()->create([
            'training_scheme_id' => null,
            'is_published' => true,
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('mentor.quizzes.store'), $this->isian($kelas))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('quizzes', 1);
    }

    /**
     * Perluasan ini tidak boleh membuka pintu bagi mentor yang tidak
     * ditugaskan ke batch skema kelas tersebut.
     */
    #[Test]
    public function mentor_yang_tidak_mengampu_tetap_ditolak(): void
    {
        $kelas = $this->kelasTanpaPengajar();

        $this->actingAs(User::factory()->mentor()->create())
            ->post(route('mentor.quizzes.store'), $this->isian($kelas))
            ->assertForbidden();

        $this->assertDatabaseCount('quizzes', 0);
    }

    #[Test]
    public function mentor_yang_mengampu_batch_skema_itu_tetap_boleh(): void
    {
        $kelas = $this->kelasTanpaPengajar();
        $pengajar = User::factory()->mentor()->create();

        Batch::factory()
            ->create(['training_scheme_id' => $kelas->training_scheme_id])
            ->mentors()
            ->attach($pengajar->id, ['role' => 'lead']);

        $this->actingAs($pengajar)
            ->post(route('mentor.quizzes.store'), $this->isian($kelas))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('quizzes', 1);
    }

    #[Test]
    public function peserta_tidak_dapat_menyentuh_penyusun_kuis(): void
    {
        $kelas = $this->kelasTanpaPengajar();

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('mentor.quizzes.store'), $this->isian($kelas))
            ->assertForbidden();

        $this->assertDatabaseCount('quizzes', 0);
    }

    /**
     * Asesmen kompetensi TIDAK ikut diperluas: menetapkan hasil
     * Kompeten menuntut lisensi asesor, dan itu urusan orangnya, bukan
     * jabatannya.
     */
    #[Test]
    public function asesmen_tetap_tertutup_bagi_owner_dan_staf(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('mentor.assessments.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('mentor.assessments.index'))
            ->assertForbidden();
    }
}
