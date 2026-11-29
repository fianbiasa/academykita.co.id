<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Learning\Actions\GradeEssayAnswer;
use App\Modules\Learning\Actions\StartQuizAttempt;
use App\Modules\Learning\Actions\SubmitQuizAttempt;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Learning\Models\QuizAnswer;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Mesin kuis: percobaan, penilaian otomatis, dan penilaian esai.
 */
class QuizEngineTest extends TestCase
{
    use RefreshDatabase;

    private function participant(): User
    {
        return User::factory()->participant()->create();
    }

    private function start(Quiz $quiz, User $user): QuizAttempt
    {
        return app(StartQuizAttempt::class)->handle($quiz, $user);
    }

    /**
     * @param  array<int, array{options?: list<int>, text?: string|null}>  $answers
     */
    private function submit(QuizAttempt $attempt, array $answers): QuizAttempt
    {
        return app(SubmitQuizAttempt::class)->handle($attempt, $answers);
    }

    // --- Percobaan ----------------------------------------------------------

    #[Test]
    public function percobaan_pertama_bernomor_satu(): void
    {
        $quiz = Quiz::factory()->create();

        $this->assertSame(1, $this->start($quiz, $this->participant())->attempt_number);
    }

    /**
     * Membuka ulang halaman kuis tidak boleh menghabiskan jatah percobaan.
     */
    #[Test]
    public function percobaan_yang_belum_dikumpulkan_dilanjutkan_bukan_ditambah(): void
    {
        $quiz = Quiz::factory()->create();
        $user = $this->participant();

        $pertama = $this->start($quiz, $user);
        $kedua = $this->start($quiz, $user);

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(1, QuizAttempt::count());
    }

    #[Test]
    public function batas_percobaan_ditegakkan(): void
    {
        $quiz = Quiz::factory()->limitedTo(1)->create();
        Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $user = $this->participant();

        $this->submit($this->start($quiz, $user), []);

        $this->expectException(LogicException::class);

        $this->start($quiz, $user);
    }

    #[Test]
    public function percobaan_peserta_lain_tidak_mengurangi_jatah(): void
    {
        $quiz = Quiz::factory()->limitedTo(1)->create();
        Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);

        $this->submit($this->start($quiz, $this->participant()), []);

        $this->assertSame(1, $this->start($quiz, $this->participant())->attempt_number);
    }

    // --- Penilaian otomatis -------------------------------------------------

    #[Test]
    public function jawaban_pilihan_tunggal_yang_benar_mendapat_nilai_penuh(): void
    {
        $quiz = Quiz::factory()->create();
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $benar = $question->correctOptionIds();

        $attempt = $this->submit(
            $this->start($quiz, $this->participant()),
            [$question->id => ['options' => $benar]],
        );

        $this->assertSame('1.00', $attempt->score);
        $this->assertTrue($attempt->is_passed);
    }

    #[Test]
    public function jawaban_yang_salah_tidak_mendapat_nilai(): void
    {
        $quiz = Quiz::factory()->create();
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $salah = $question->options()->where('is_correct', false)->value('id');

        $attempt = $this->submit(
            $this->start($quiz, $this->participant()),
            [$question->id => ['options' => [$salah]]],
        );

        $this->assertSame('0.00', $attempt->score);
        $this->assertFalse($attempt->is_passed);
    }

    /**
     * Nilai sebagian membuat peserta yang mencentang semua pilihan selalu
     * mendapat angka — pada uji kompetensi itu menyesatkan.
     */
    #[Test]
    public function pilihan_jamak_dinilai_utuh_bukan_sebagian(): void
    {
        $quiz = Quiz::factory()->create();
        $question = Question::factory()->multiple()->withOptions(4, correct: 2)
            ->create(['quiz_id' => $quiz->id]);

        $benar = $question->correctOptionIds();

        $sebagian = $this->submit(
            $this->start($quiz, $this->participant()),
            [$question->id => ['options' => [$benar[0]]]],
        );

        $this->assertSame('0.00', $sebagian->score);

        $utuh = $this->submit(
            $this->start($quiz, $this->participant()),
            [$question->id => ['options' => $benar]],
        );

        $this->assertSame('1.00', $utuh->score);
    }

    #[Test]
    public function soal_yang_tidak_dijawab_dihitung_salah(): void
    {
        $quiz = Quiz::factory()->create();
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);

        $attempt = $this->submit($this->start($quiz, $this->participant()), []);

        $this->assertSame('0.00', $attempt->score);
        $this->assertFalse(QuizAnswer::where('question_id', $question->id)->value('is_correct'));
    }

    // --- Esai ---------------------------------------------------------------

    /**
     * Menetapkan kelulusan sebelum esainya dinilai berarti peserta
     * dinyatakan tidak lulus atas soal yang belum dibaca siapa pun.
     */
    #[Test]
    public function kelulusan_ditahan_selama_esai_belum_dinilai(): void
    {
        $quiz = Quiz::factory()->create();
        Question::factory()->essay()->create(['quiz_id' => $quiz->id]);

        $attempt = $this->submit(
            $this->start($quiz, $this->participant()),
            [],
        );

        $this->assertNull($attempt->is_passed);
        $this->assertTrue($attempt->awaitsGrading());
    }

    #[Test]
    public function penilaian_esai_menuntaskan_kelulusan(): void
    {
        $quiz = Quiz::factory()->create();
        $essay = Question::factory()->essay()->create(['quiz_id' => $quiz->id, 'score' => 10]);

        $attempt = $this->submit(
            $this->start($quiz, $this->participant()),
            [$essay->id => ['text' => 'Jawaban peserta.']],
        );

        $answer = QuizAnswer::firstOrFail();

        $hasil = app(GradeEssayAnswer::class)->handle(
            $answer,
            User::factory()->mentor()->create(),
            8.0,
            'Cukup lengkap.',
        );

        $this->assertSame('8.00', $hasil->score);
        $this->assertTrue($hasil->is_passed);
        $this->assertFalse($hasil->awaitsGrading());
        $this->assertSame('Cukup lengkap.', $answer->fresh()?->feedback);
    }

    /**
     * Mentor yang salah ketik tidak boleh membuat satu soal bernilai lebih
     * dari bobotnya.
     */
    #[Test]
    public function nilai_esai_dijepit_pada_bobot_soalnya(): void
    {
        $quiz = Quiz::factory()->create();
        $essay = Question::factory()->essay()->create(['quiz_id' => $quiz->id, 'score' => 5]);

        $attempt = $this->submit($this->start($quiz, $this->participant()), []);

        $hasil = app(GradeEssayAnswer::class)->handle(
            QuizAnswer::firstOrFail(),
            User::factory()->mentor()->create(),
            999.0,
        );

        $this->assertSame('5.00', $hasil->score);
        $this->assertSame(5, $essay->score);
    }
}
