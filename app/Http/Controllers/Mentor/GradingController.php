<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Mentor\Concerns\AuthorizesTeaching;
use App\Modules\Learning\Actions\GradeEssayAnswer;
use App\Modules\Learning\Models\QuizAnswer;
use App\Modules\Learning\Models\QuizAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Antrean penilaian esai.
 */
class GradingController
{
    use AuthorizesTeaching;

    public function __construct(private readonly GradeEssayAnswer $grade) {}

    public function index(Request $request): Response
    {
        $courseIds = $this->taughtCourseIds($request->user());

        /*
         * Jumlah esai tertunda dihitung lewat withCount, bukan dengan
         * memanggil relasinya di dalam map(): relasi yang dipanggil
         * sebagai query-builder selalu menembak satu SELECT per baris,
         * dan with() tidak menolong. Antrean skema populer berisi ratusan
         * percobaan, jadi satu pembukaan halaman berarti ratusan kueri.
         *
         * Dipaginasi pula — daftarnya tidak punya batas alami.
         */
        $attempts = QuizAttempt::query()
            ->whereNotNull('submitted_at')
            ->whereHas('answers', fn ($q) => $q->whereNull('is_correct'))
            ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['quiz:id,title', 'participant:id,name'])
            ->withCount([
                'answers as pending_count' => fn ($q) => $q->whereNull('is_correct'),
            ])
            ->orderBy('submitted_at')
            ->paginate(25);

        return inertia('mentor/grading/index', [
            'attempts' => $attempts->through(fn (QuizAttempt $a): array => [
                'id' => $a->id,
                'quizTitle' => $a->quiz?->title,
                'participantName' => $a->participant?->name,
                'attemptNumber' => $a->attempt_number,
                'submittedAt' => $a->submitted_at?->toDateTimeString(),
                'pendingCount' => $a->pending_count,
            ]),
        ]);
    }

    public function show(Request $request, QuizAttempt $attempt): Response
    {
        $this->assertTeaches($request->user(), $attempt->quiz?->course);

        $attempt->load(['quiz:id,title,passing_score', 'participant:id,name', 'answers.question']);

        return inertia('mentor/grading/show', [
            'attempt' => [
                'id' => $attempt->id,
                'quizTitle' => $attempt->quiz?->title,
                'participantName' => $attempt->participant?->name,
                'attemptNumber' => $attempt->attempt_number,
                'score' => $attempt->score,
                'maxScore' => $attempt->max_score,
                'isPassed' => $attempt->is_passed,
            ],
            'answers' => $attempt->answers
                ->filter(fn (QuizAnswer $a): bool => $a->question?->type->isAutoGradable() === false)
                ->map(fn (QuizAnswer $a): array => [
                    'id' => $a->id,
                    'questionText' => $a->question?->text,
                    'maxScore' => $a->question?->score,
                    'answerText' => $a->answer_text,
                    'scoreAwarded' => $a->score_awarded,
                    'feedback' => $a->feedback,
                    'isGraded' => $a->is_correct !== null,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(Request $request, QuizAnswer $answer): RedirectResponse
    {
        $this->assertTeaches($request->user(), $answer->attempt?->quiz?->course);

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ], [], ['score' => 'nilai', 'feedback' => 'umpan balik']);

        $this->grade->handle(
            $answer,
            $request->user(),
            (float) $validated['score'],
            $validated['feedback'] ?? null,
        );

        return back()->with('success', 'Penilaian tersimpan.');
    }
}
