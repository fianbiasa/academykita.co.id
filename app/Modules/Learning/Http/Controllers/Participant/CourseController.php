<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Participant;

use App\Modules\Learning\Enums\LessonProgressStatus;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonNote;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Learning\Services\CourseAccess;
use App\Modules\Shared\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Response;

/**
 * Kelas online dari sisi peserta.
 *
 * @phpstan-type RingkasanKuis array{
 *     id: int,
 *     moduleId: int|null,
 *     title: string,
 *     typeLabel: string,
 *     questionCount: int,
 *     durationMinutes: int|null,
 *     passingScore: int,
 *     maxAttempts: int|null,
 *     attemptCount: int,
 *     isPassed: bool,
 *     awaitsGrading: bool,
 * }
 */
class CourseController
{
    public function __construct(private readonly CourseAccess $access) {}

    public function index(Request $request): Response
    {
        $accesses = CourseEnrollment::query()
            ->with('course:id,title,slug,thumbnail_path,level,estimated_minutes')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return inertia('participant/courses/index', [
            'courses' => $accesses
                ->filter(fn (CourseEnrollment $a): bool => $a->course !== null)
                ->map(fn (CourseEnrollment $a): array => [
                    'title' => $a->course->title,
                    'slug' => $a->course->slug,
                    'thumbnailPath' => $a->course->thumbnail_path,
                    'level' => $a->course->level->label(),
                    'estimatedMinutes' => $a->course->estimated_minutes,
                    'progressPercent' => $a->progress_percent,
                    'isCompleted' => $a->isCompleted(),
                    'hasExpired' => $a->hasExpired(),
                    'expiresAt' => $a->access_expires_at?->toDateString(),
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Garis besar kelas: daftar modul, pelajaran, dan kemajuannya.
     */
    public function show(Request $request, Course $course): Response
    {
        $this->authorizeCourse($request, $course);

        return inertia('participant/courses/show', [
            'course' => $this->outline($request, $course),
        ]);
    }

    /**
     * Pemutar satu pelajaran.
     */
    public function lesson(Request $request, Course $course, string $lessonSlug): Response
    {
        $lesson = $this->lessonOf($course, $lessonSlug);

        // Pelajaran pratinjau terbuka tanpa akses kelas, sehingga izinnya
        // diperiksa pada pelajaran — bukan pada kelasnya.
        abort_unless($request->user()->can('view', $lesson), 403);

        $progress = LessonProgress::where('user_id', $request->user()->id)
            ->where('lesson_id', $lesson->getKey())
            ->first();

        return inertia('participant/courses/lesson', [
            'course' => $this->outline($request, $course),
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'slug' => $lesson->slug,
                'type' => $lesson->type->value,
                'typeLabel' => $lesson->type->label(),
                'content' => $lesson->content,
                'videoProvider' => $lesson->video_provider?->value,
                'videoUrl' => $lesson->video_url,
                'externalUrl' => $lesson->external_url,
                'hasAttachment' => $lesson->attachment_path !== null,
                'durationSeconds' => $lesson->duration_seconds,
                'isCompleted' => $progress?->isCompleted() ?? false,
                'lastPositionSeconds' => $progress === null ? 0 : (int) $progress->last_position_seconds,
            ],
            'note' => LessonNote::where('user_id', $request->user()->id)
                ->where('lesson_id', $lesson->getKey())
                ->value('body'),
        ]);
    }

    /**
     * Mencari pelajaran berdasarkan slug, dibatasi pada kelas ini.
     *
     * Pencarian global akan membuat slug milik kelas lain dapat dibuka
     * lewat URL kelas ini — izinnya ikut dihitung dari kelas yang salah.
     */
    private function lessonOf(Course $course, string $slug): Lesson
    {
        $lesson = Lesson::query()
            ->whereIn('course_module_id', CourseModule::where('course_id', $course->getKey())->select('id'))
            ->where('slug', $slug)
            ->first();

        abort_if($lesson === null, 404);

        return $lesson;
    }

    private function authorizeCourse(Request $request, Course $course): void
    {
        abort_unless($request->user()->can('learn', $course), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function outline(Request $request, Course $course): array
    {
        $user = $request->user();
        $course->load('modules.lessons');

        $completed = LessonProgress::query()
            ->where('user_id', $user->id)
            ->where('status', LessonProgressStatus::Completed->value)
            ->pluck('lesson_id')
            ->all();

        $locked = $this->access->lockedLessonIds($user, $course);
        $access = $this->access->enrollmentFor($user, $course);
        $kuis = $this->kuisKelas($user, $course);

        return [
            'title' => $course->title,
            'slug' => $course->slug,
            'requiresSequential' => $course->requires_sequential,
            'progressPercent' => $access === null ? 0 : (int) $access->progress_percent,
            'modules' => $course->modules->map(fn (CourseModule $module): array => [
                'title' => $module->title,
                'summary' => $module->summary,
                'lessons' => $module->lessons->map(fn (Lesson $lesson): array => [
                    'title' => $lesson->title,
                    'slug' => $lesson->slug,
                    'typeLabel' => $lesson->type->label(),
                    'durationSeconds' => $lesson->duration_seconds,
                    'isPreview' => $lesson->is_preview,
                    'isCompleted' => in_array($lesson->id, $completed, true),
                    'isLocked' => in_array($lesson->id, $locked, true),
                ])->all(),
                'quizzes' => $kuis->get($module->id, collect())->values()->all(),
            ])->all(),
            /*
             * Kuis yang tidak menempel pada modul mana pun — pra-tes dan
             * pasca-tes tingkat kelas. Ditempatkan terpisah agar tidak
             * menggantung di bawah modul terakhir, yang membuatnya
             * tampak seolah bagian dari modul itu.
             */
            'quizzes' => $kuis->get(null, collect())->values()->all(),
        ];
    }

    /**
     * Kuis kelas ini, dikelompokkan menurut modulnya.
     *
     * Tanpa ini peserta tidak punya jalan apa pun menuju kuis: daftar
     * isi hanya memuat pelajaran, dasbor tidak menyebut kuis sama
     * sekali, dan satu-satunya cara membukanya adalah mengetik
     * `/peserta/kuis/{id}` sendiri. Soal yang sudah disusun mentor
     * karena itu tidak pernah terlihat oleh seorang pun — persis yang
     * dilaporkan pada 3 Desember 2026.
     *
     * Kuis tanpa satu pun soal tidak ikut ditampilkan. Ia kerangka yang
     * belum selesai disusun mentor, dan menawarkannya kepada peserta
     * hanya menghasilkan percobaan bernilai nol atas lembar yang memang
     * kosong.
     *
     * @return Collection<int|string, Collection<int, RingkasanKuis>>
     */
    private function kuisKelas(User $user, Course $course): Collection
    {
        $quizzes = Quiz::query()
            ->published()
            ->where('course_id', $course->getKey())
            /*
             * `has`, bukan `having` atas hasil `withCount`: HAVING tanpa
             * agregat ditolak SQLite, yang dipakai seluruh rangkaian tes
             * — lihat tests/Architecture/PortableSqlGuardTest.
             */
            ->has('questions')
            ->withCount('questions')
            ->orderBy('id')
            ->get();

        if ($quizzes->isEmpty()) {
            return collect();
        }

        $percobaan = QuizAttempt::query()
            ->where('user_id', $user->getKey())
            ->whereIn('quiz_id', $quizzes->modelKeys())
            ->whereNotNull('submitted_at')
            ->get()
            ->groupBy('quiz_id');

        return $quizzes
            ->map(function (Quiz $quiz) use ($percobaan): array {
                /** @var Collection<int, QuizAttempt> $milikKuis */
                $milikKuis = $percobaan->get($quiz->getKey(), collect());

                return [
                    'id' => $quiz->id,
                    'moduleId' => $quiz->course_module_id,
                    'title' => $quiz->title,
                    'typeLabel' => $quiz->type->label(),
                    'questionCount' => $quiz->questions_count,
                    'durationMinutes' => $quiz->duration_minutes,
                    'passingScore' => $quiz->passing_score,
                    'maxAttempts' => $quiz->max_attempts,
                    'attemptCount' => $milikKuis->count(),
                    'isPassed' => $milikKuis->contains(fn (QuizAttempt $a): bool => (bool) $a->is_passed),
                    /*
                     * Menunggu penilaian, bukan "belum lulus": kuis
                     * beresai belum punya nilai sampai mentor
                     * memeriksanya, dan menandainya gagal membuat
                     * peserta mengulang percobaan yang sebenarnya sudah
                     * selesai ia kerjakan.
                     */
                    'awaitsGrading' => $milikKuis->contains(fn (QuizAttempt $a): bool => $a->awaitsGrading()),
                ];
            })
            ->groupBy('moduleId');
    }
}
