<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Mentor;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Learning\Models\QuizAnswer;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Alur kuis: penyusunan oleh mentor, pengerjaan peserta, penilaian esai.
 */
class QuizWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Course, 2: Quiz}
     */
    private function taughtQuiz(): array
    {
        $scheme = TrainingScheme::factory()->create();
        $mentor = User::factory()->mentor()->create();

        Batch::factory()->create(['training_scheme_id' => $scheme->id])
            ->mentors()->attach($mentor->id);

        $course = Course::factory()->create(['training_scheme_id' => $scheme->id]);
        $quiz = Quiz::factory()->create(['course_id' => $course->id]);

        return [$mentor, $course, $quiz];
    }

    private function enrolled(Course $course): User
    {
        $user = User::factory()->participant()->create();

        CourseEnrollment::factory()->create([
            'course_id' => $course->id,
            'user_id' => $user->id,
        ]);

        return $user;
    }

    // --- Kewenangan mentor --------------------------------------------------

    #[Test]
    public function mentor_melihat_kuis_kelas_yang_diampunya(): void
    {
        [$mentor, , $quiz] = $this->taughtQuiz();

        $this->actingAs($mentor)
            ->get('/mentor/kuis')
            ->assertOk()
            ->assertSee($quiz->title);
    }

    /**
     * Mentor tidak ditautkan langsung ke kelas, melainkan lewat batch.
     * Tanpa penelusuran itu, satu-satunya pilihan adalah membuka seluruh
     * kuis bagi setiap mentor.
     */
    #[Test]
    public function mentor_tidak_dapat_membuka_kuis_kelas_yang_tidak_diampunya(): void
    {
        [$mentor] = $this->taughtQuiz();
        $asing = Quiz::factory()->create();

        $this->actingAs($mentor)->get("/mentor/kuis/{$asing->id}")->assertForbidden();
    }

    #[Test]
    public function kelas_tanpa_skema_tidak_dapat_diklaim_mentor_mana_pun(): void
    {
        [$mentor] = $this->taughtQuiz();
        $berdiriSendiri = Quiz::factory()->create([
            'course_id' => Course::factory()->create(['training_scheme_id' => null])->id,
        ]);

        $this->actingAs($mentor)
            ->get("/mentor/kuis/{$berdiriSendiri->id}")
            ->assertForbidden();
    }

    #[Test]
    public function mentor_dapat_menambah_soal_pilihan(): void
    {
        [$mentor, , $quiz] = $this->taughtQuiz();

        $this->actingAs($mentor)
            ->post("/mentor/kuis/{$quiz->id}/soal", [
                'type' => 'single_choice',
                'text' => 'Apa kepanjangan APD?',
                'score' => 2,
                'options' => [
                    ['text' => 'Alat Pelindung Diri', 'is_correct' => '1'],
                    ['text' => 'Alat Pemadam Darurat', 'is_correct' => '0'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $question = Question::firstOrFail();

        $this->assertSame(2, $question->score);
        $this->assertCount(1, $question->correctOptionIds());
    }

    #[Test]
    public function soal_pilihan_tanpa_daftar_jawaban_ditolak(): void
    {
        [$mentor, , $quiz] = $this->taughtQuiz();

        $this->actingAs($mentor)
            ->post("/mentor/kuis/{$quiz->id}/soal", [
                'type' => 'single_choice',
                'text' => 'Tanpa pilihan?',
                'score' => 1,
            ])
            ->assertSessionHasErrors('options');
    }

    // --- Pengerjaan peserta -------------------------------------------------

    #[Test]
    public function peserta_tanpa_akses_kelas_tidak_dapat_membuka_kuis(): void
    {
        [, , $quiz] = $this->taughtQuiz();

        $this->actingAs(User::factory()->participant()->create())
            ->get("/peserta/kuis/{$quiz->id}")
            ->assertForbidden();
    }

    /**
     * Kunci jawaban tidak boleh ikut terkirim selama pengerjaan: siapa pun
     * yang membuka alat pengembang akan membacanya.
     */
    #[Test]
    public function kunci_jawaban_tidak_terkirim_saat_pengerjaan(): void
    {
        [, $course, $quiz] = $this->taughtQuiz();
        Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $user = $this->enrolled($course);

        $this->actingAs($user)->post("/peserta/kuis/{$quiz->id}/mulai");

        $attempt = QuizAttempt::firstOrFail();
        $html = (string) $this->actingAs($user)
            ->get("/peserta/kuis/percobaan/{$attempt->id}")
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('isCorrect', $html);
        $this->assertStringNotContainsString('is_correct', $html);
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_percobaan_orang_lain(): void
    {
        [, $course, $quiz] = $this->taughtQuiz();
        $pemilik = $this->enrolled($course);

        $this->actingAs($pemilik)->post("/peserta/kuis/{$quiz->id}/mulai");
        $attempt = QuizAttempt::firstOrFail();

        $this->actingAs($this->enrolled($course))
            ->get("/peserta/kuis/percobaan/{$attempt->id}")
            ->assertForbidden();
    }

    /**
     * Pewaktu di peramban dapat dihentikan siapa pun yang membuka alat
     * pengembang, jadi batas waktunya ditegakkan server.
     */
    #[Test]
    public function pengumpulan_yang_lewat_batas_waktu_dinilai_kosong(): void
    {
        [, $course] = $this->taughtQuiz();
        $quiz = Quiz::factory()->timed(30)->create(['course_id' => $course->id]);
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $user = $this->enrolled($course);

        $this->actingAs($user)->post("/peserta/kuis/{$quiz->id}/mulai");
        $attempt = QuizAttempt::firstOrFail();

        $this->travel(40)->minutes();

        $this->actingAs($user)->post("/peserta/kuis/percobaan/{$attempt->id}", [
            'answers' => [
                $question->id => ['options' => $question->correctOptionIds()],
            ],
        ]);

        $this->assertSame('0.00', $attempt->fresh()?->score);
    }

    #[Test]
    public function pengumpulan_sebelum_batas_waktu_dinilai_seperti_biasa(): void
    {
        [, $course] = $this->taughtQuiz();
        $quiz = Quiz::factory()->timed(30)->create(['course_id' => $course->id]);
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $user = $this->enrolled($course);

        $this->actingAs($user)->post("/peserta/kuis/{$quiz->id}/mulai");
        $attempt = QuizAttempt::firstOrFail();

        $this->actingAs($user)->post("/peserta/kuis/percobaan/{$attempt->id}", [
            'answers' => [
                $question->id => ['options' => $question->correctOptionIds()],
            ],
        ]);

        $this->assertSame('1.00', $attempt->fresh()?->score);
    }

    /**
     * Pada pre-test, menampilkan kunci membuat post-test kehilangan
     * maknanya.
     */
    #[Test]
    public function kunci_tidak_ditampilkan_bila_kuisnya_melarang(): void
    {
        [, $course] = $this->taughtQuiz();
        $quiz = Quiz::factory()->create([
            'course_id' => $course->id,
            'show_correct_answers' => false,
        ]);
        Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $user = $this->enrolled($course);

        $this->actingAs($user)->post("/peserta/kuis/{$quiz->id}/mulai");
        $attempt = QuizAttempt::firstOrFail();
        $this->actingAs($user)->post("/peserta/kuis/percobaan/{$attempt->id}", ['answers' => []]);

        $this->actingAs($user)
            ->get("/peserta/kuis/percobaan/{$attempt->id}/hasil")
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('quiz.showCorrectAnswers', false)
                ->where('answers.0.options', [])
                ->where('answers.0.explanation', null),
            );
    }

    // --- Penilaian esai -----------------------------------------------------

    #[Test]
    public function mentor_menilai_esai_dari_antrean(): void
    {
        [$mentor, $course] = $this->taughtQuiz();
        $quiz = Quiz::factory()->create(['course_id' => $course->id]);
        $essay = Question::factory()->essay()->create(['quiz_id' => $quiz->id, 'score' => 10]);
        $user = $this->enrolled($course);

        $this->actingAs($user)->post("/peserta/kuis/{$quiz->id}/mulai");
        $attempt = QuizAttempt::firstOrFail();
        $this->actingAs($user)->post("/peserta/kuis/percobaan/{$attempt->id}", [
            'answers' => [$essay->id => ['text' => 'Jawaban saya.']],
        ]);

        $this->actingAs($mentor)->get('/mentor/penilaian')->assertOk()->assertSee($user->name);

        $answer = QuizAnswer::firstOrFail();

        $this->actingAs($mentor)
            ->post("/mentor/penilaian/jawaban/{$answer->id}", [
                'score' => 9,
                'feedback' => 'Bagus.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('9.00', $attempt->fresh()?->score);
        $this->assertTrue($attempt->fresh()?->is_passed);
    }

    /**
     * Tanpa pembatasan, angkanya menghitung seluruh percobaan di sistem:
     * mentor melihat angka yang bukan pekerjaannya, lalu membuka antrean
     * yang kosong.
     */
    #[Test]
    public function hitungan_menunggu_penilaian_hanya_kelas_yang_diampu(): void
    {
        [$mentor, $course] = $this->taughtQuiz();

        // Percobaan pada kelas yang TIDAK diampu mentor ini.
        $asing = Quiz::factory()->create();
        $essayAsing = Question::factory()->essay()->create(['quiz_id' => $asing->id]);
        QuizAnswer::create([
            'quiz_attempt_id' => QuizAttempt::create([
                'quiz_id' => $asing->id,
                'user_id' => User::factory()->participant()->create()->id,
                'attempt_number' => 1,
                'started_at' => now(),
                'submitted_at' => now(),
            ])->id,
            'question_id' => $essayAsing->id,
            'is_correct' => null,
        ]);

        $this->actingAs($mentor)
            ->get('/mentor')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->where('awaitingGrading', 0));

        $this->assertNotNull($course);
    }

    #[Test]
    public function mentor_lain_tidak_dapat_menilai_jawaban_kelas_yang_bukan_tugasnya(): void
    {
        [, $course] = $this->taughtQuiz();
        $quiz = Quiz::factory()->create(['course_id' => $course->id]);
        $essay = Question::factory()->essay()->create(['quiz_id' => $quiz->id]);
        $user = $this->enrolled($course);

        $this->actingAs($user)->post("/peserta/kuis/{$quiz->id}/mulai");
        $attempt = QuizAttempt::firstOrFail();
        $this->actingAs($user)->post("/peserta/kuis/percobaan/{$attempt->id}", [
            'answers' => [$essay->id => ['text' => 'Jawaban.']],
        ]);

        $this->actingAs(User::factory()->mentor()->create())
            ->post('/mentor/penilaian/jawaban/'.QuizAnswer::firstOrFail()->id, ['score' => 5])
            ->assertForbidden();
    }
}
