<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Mentor\Concerns\AuthorizesTeaching;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\QuizType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Inertia\Response;

/**
 * Penyusun kuis untuk mentor.
 */
class QuizController
{
    use AuthorizesTeaching;

    public function index(Request $request): Response
    {
        $courseIds = $this->taughtCourseIds($request->user());

        return inertia('mentor/quizzes/index', [
            'quizzes' => Quiz::query()
                ->whereIn('course_id', $courseIds)
                ->with('course:id,title')
                ->withCount('questions', 'attempts')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Quiz $quiz): array => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'courseTitle' => $quiz->course?->title,
                    'type' => $quiz->type->label(),
                    'questionsCount' => $quiz->questions_count,
                    'attemptsCount' => $quiz->attempts_count,
                    'isPublished' => $quiz->is_published,
                ])->all(),
            'courses' => Course::whereIn('id', $courseIds)
                ->orderBy('title')
                ->get(['id', 'title'])
                ->all(),
            'types' => collect(QuizType::cases())
                ->map(fn (QuizType $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuiz($request, withCourse: true);

        $course = Course::whereKey($validated['course_id'])->first();
        $this->assertTeaches($request->user(), $course);

        $quiz = Quiz::create($validated);

        return to_route('mentor.quizzes.show', $quiz)->with('success', 'Kuis dibuat.');
    }

    public function show(Request $request, Quiz $quiz): Response
    {
        $this->assertTeaches($request->user(), $quiz->course);

        $quiz->load('questions.options', 'course:id,title');

        return inertia('mentor/quizzes/show', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'courseTitle' => $quiz->course?->title,
                'type' => $quiz->type->value,
                'description' => $quiz->description,
                'passing_score' => $quiz->passing_score,
                'duration_minutes' => $quiz->duration_minutes,
                'max_attempts' => $quiz->max_attempts,
                'shuffle_questions' => $quiz->shuffle_questions,
                'show_correct_answers' => $quiz->show_correct_answers,
                'is_published' => $quiz->is_published,
            ],
            'questions' => $quiz->questions->map(fn (Question $q): array => [
                'id' => $q->id,
                'type' => $q->type->value,
                'typeLabel' => $q->type->label(),
                'text' => $q->text,
                'imagePath' => $q->image_path,
                'score' => $q->score,
                'explanation' => $q->explanation,
                'options' => $q->options->map(fn ($o): array => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'isCorrect' => $o->is_correct,
                ])->all(),
            ])->all(),
            'types' => collect(QuizType::cases())
                ->map(fn (QuizType $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->all(),
            'questionTypes' => collect(QuestionType::cases())
                ->map(fn (QuestionType $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->all(),
        ]);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertTeaches($request->user(), $quiz->course);

        // Kelas sebuah kuis tidak dapat dipindahkan lewat form pengaturan:
        // percobaan yang sudah berjalan terikat pada kelas asalnya.
        $quiz->update($this->validateQuiz($request, withCourse: false));

        return back()->with('success', 'Kuis diperbarui.');
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertTeaches($request->user(), $quiz->course);

        $quiz->delete();

        return to_route('mentor.quizzes.index')->with('success', 'Kuis dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuiz(Request $request, bool $withCourse): array
    {
        return $request->validate([
            ...($withCourse ? ['course_id' => ['required', Rule::exists('courses', 'id')]] : []),
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', new Enum(QuizType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'shuffle_questions' => ['boolean'],
            'show_correct_answers' => ['boolean'],
            'is_published' => ['boolean'],
        ], [], [
            'course_id' => 'kelas',
            'title' => 'judul kuis',
            'passing_score' => 'nilai kelulusan',
            'duration_minutes' => 'batas waktu',
            'max_attempts' => 'batas percobaan',
        ]);
    }
}
