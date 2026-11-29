<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Participant;

use App\Modules\Learning\Actions\StartQuizAttempt;
use App\Modules\Learning\Actions\SubmitQuizAttempt;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Learning\Models\QuizAnswer;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Learning\Services\CourseAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use LogicException;

/**
 * Pengerjaan kuis oleh peserta.
 */
class QuizController
{
    /**
     * Kelonggaran pengumpulan setelah batas waktu habis, dalam detik.
     *
     * Sambungan yang putus pada menit terakhir tidak boleh menihilkan
     * seluruh pekerjaan peserta; kelonggaran ini cukup untuk satu kali
     * kirim ulang, tetapi tidak cukup untuk mengerjakan soal tambahan.
     */
    private const GRACE_SECONDS = 120;

    public function __construct(
        private readonly CourseAccess $access,
        private readonly StartQuizAttempt $starter,
        private readonly SubmitQuizAttempt $submitter,
    ) {}

    public function show(Request $request, Quiz $quiz): Response
    {
        $this->authorizeQuiz($request, $quiz);

        $attempts = QuizAttempt::where('quiz_id', $quiz->getKey())
            ->where('user_id', $request->user()->id)
            ->orderByDesc('attempt_number')
            ->get();

        return inertia('participant/quizzes/show', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'typeLabel' => $quiz->type->label(),
                'description' => $quiz->description,
                'passingScore' => $quiz->passing_score,
                'durationMinutes' => $quiz->duration_minutes,
                'maxAttempts' => $quiz->max_attempts,
                'questionCount' => $quiz->questions()->count(),
                'courseSlug' => $quiz->course?->slug,
            ],
            'attempts' => $attempts->map(fn (QuizAttempt $a): array => [
                'id' => $a->id,
                'number' => $a->attempt_number,
                'submittedAt' => $a->submitted_at?->toDateTimeString(),
                'score' => $a->score,
                'maxScore' => $a->max_score,
                'isPassed' => $a->is_passed,
                'awaitsGrading' => $a->awaitsGrading(),
            ])->all(),
            'canStart' => $this->starter->isAllowed($quiz, $request->user()),
        ]);
    }

    public function start(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($request, $quiz);

        try {
            $attempt = $this->starter->handle($quiz, $request->user());
        } catch (LogicException $exception) {
            return back()->withErrors(['quiz' => $exception->getMessage()]);
        }

        return to_route('peserta.quizzes.take', $attempt);
    }

    public function take(Request $request, QuizAttempt $attempt): Response
    {
        $this->authorizeAttempt($request, $attempt);
        abort_if($attempt->isSubmitted(), 404);

        $quiz = $attempt->quiz;
        $questions = $quiz->questions()->with('options')->get();

        /*
         * Pengacakan dilakukan di server dan diikat pada id percobaan,
         * sehingga urutannya tetap sama bila peserta menyegarkan halaman.
         * Mengacak di peramban membuat urutan berubah setiap muat ulang,
         * dan jawaban yang sudah ditandai ikut berpindah tempat.
         */
        if ($quiz->shuffle_questions) {
            $questions = $questions
                ->sortBy(fn (Question $q): string => md5($attempt->id.':'.$q->getKey()))
                ->values();
        }

        return inertia('participant/quizzes/take', [
            'attempt' => [
                'id' => $attempt->id,
                'number' => $attempt->attempt_number,
                'secondsRemaining' => $this->secondsRemaining($attempt),
            ],
            'quiz' => [
                'title' => $quiz->title,
                'durationMinutes' => $quiz->duration_minutes,
            ],
            'questions' => $questions->map(fn (Question $q): array => [
                'id' => $q->id,
                'type' => $q->type->value,
                'text' => $q->text,
                'imagePath' => $q->image_path,
                'score' => $q->score,
                // Kunci jawaban tidak pernah dikirim selama pengerjaan.
                'options' => $q->options->map(fn ($o): array => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'imagePath' => $o->image_path,
                ])->all(),
            ])->all(),
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeAttempt($request, $attempt);
        abort_if($attempt->isSubmitted(), 404);

        $validated = $request->validate([
            'answers' => ['present', 'array'],
            'answers.*.options' => ['nullable', 'array'],
            'answers.*.options.*' => ['integer'],
            'answers.*.text' => ['nullable', 'string', 'max:10000'],
        ]);

        /** @var array<int, array{options?: list<int>, text?: string|null}> $answers */
        $answers = $validated['answers'];

        /*
         * Pengumpulan yang lewat batas waktu dinilai sebagai lembar kosong.
         * Menerimanya apa adanya berarti batas waktu tidak pernah benar-
         * benar berlaku: pewaktu di peramban dapat dihentikan siapa pun
         * yang membuka alat pengembang.
         */
        if ($this->isLate($attempt)) {
            $answers = [];
        }

        $this->submitter->handle($attempt, $answers);

        return to_route('peserta.quizzes.result', $attempt);
    }

    public function result(Request $request, QuizAttempt $attempt): Response
    {
        $this->authorizeAttempt($request, $attempt);
        abort_unless($attempt->isSubmitted(), 404);

        $quiz = $attempt->quiz;
        $attempt->load(['answers.question.options']);

        return inertia('participant/quizzes/result', [
            'attempt' => [
                'id' => $attempt->id,
                'number' => $attempt->attempt_number,
                'score' => $attempt->score,
                'maxScore' => $attempt->max_score,
                'isPassed' => $attempt->is_passed,
                'awaitsGrading' => $attempt->awaitsGrading(),
                'timeSpentSeconds' => $attempt->time_spent_seconds,
            ],
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'passingScore' => $quiz->passing_score,
                'showCorrectAnswers' => $quiz->show_correct_answers,
            ],
            'answers' => $attempt->answers->map(fn (QuizAnswer $a): array => [
                'questionText' => $a->question?->text,
                'imagePath' => $a->question?->image_path,
                'maxScore' => $a->question?->score,
                'scoreAwarded' => $a->score_awarded,
                'isCorrect' => $a->is_correct,
                'answerText' => $a->answer_text,
                'feedback' => $a->feedback,
                'selectedOptionIds' => $a->selected_option_ids ?? [],
                /*
                 * Kunci dan pembahasan hanya ikut bila kuisnya memang
                 * mengizinkan. Pada pre-test, menampilkannya membuat
                 * post-test kehilangan maknanya.
                 */
                'options' => $quiz->show_correct_answers
                    ? ($a->question?->options->map(fn ($o): array => [
                        'id' => $o->id,
                        'text' => $o->text,
                        'isCorrect' => $o->is_correct,
                    ])->all() ?? [])
                    : [],
                'explanation' => $quiz->show_correct_answers ? $a->question?->explanation : null,
            ])->all(),
        ]);
    }

    private function secondsRemaining(QuizAttempt $attempt): ?int
    {
        if ($attempt->quiz->duration_minutes === null) {
            return null;
        }

        $deadline = $attempt->started_at->addMinutes($attempt->quiz->duration_minutes);

        return max(0, (int) now()->diffInSeconds($deadline, false));
    }

    private function isLate(QuizAttempt $attempt): bool
    {
        if ($attempt->quiz->duration_minutes === null) {
            return false;
        }

        return now()->greaterThan(
            $attempt->started_at
                ->addMinutes($attempt->quiz->duration_minutes)
                ->addSeconds(self::GRACE_SECONDS),
        );
    }

    private function authorizeQuiz(Request $request, Quiz $quiz): void
    {
        abort_unless($quiz->is_published, 404);

        $course = $quiz->course;
        abort_if($course === null, 404);
        abort_unless($this->access->canViewCourse($request->user(), $course), 403);
    }

    private function authorizeAttempt(Request $request, QuizAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);

        $this->authorizeQuiz($request, $attempt->quiz);
    }
}
