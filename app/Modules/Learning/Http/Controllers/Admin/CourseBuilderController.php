<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Admin;

use App\Modules\Learning\Concerns\MembatasiKelasMentor;
use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\VideoProvider;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * Penyusun isi kelas: modul, pelajaran, dan urutannya.
 */
class CourseBuilderController
{
    use MembatasiKelasMentor;

    public function show(Course $course): Response
    {
        $this->pastikanBolehMengelola($course);

        $course->load(['modules.lessons']);

        return inertia('admin/courses/builder', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'isPublished' => $course->is_published,
                'requiresSequential' => $course->requires_sequential,
            ],
            'modules' => $course->modules->map(fn (CourseModule $module): array => [
                'id' => $module->id,
                'title' => $module->title,
                'summary' => $module->summary,
                'lessons' => $module->lessons->map(fn (Lesson $lesson): array => [
                    'id' => $lesson->id,
                    'title' => $lesson->title,
                    'slug' => $lesson->slug,
                    'type' => $lesson->type->value,
                    'typeLabel' => $lesson->type->label(),
                    'isPreview' => $lesson->is_preview,
                    'durationSeconds' => $lesson->duration_seconds,
                ])->all(),
            ])->all(),
            'lessonTypes' => collect(LessonType::cases())
                ->map(fn (LessonType $type): array => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
            'videoProviders' => collect(VideoProvider::cases())
                ->map(fn (VideoProvider $p): array => ['value' => $p->value, 'label' => $p->label()])
                ->all(),
        ]);
    }

    /**
     * Menyimpan urutan modul sekaligus urutan pelajaran di dalamnya.
     *
     * Satu permintaan untuk keduanya, karena memindahkan pelajaran antar
     * modul mengubah dua hal sekaligus: induknya dan posisinya. Dipisah
     * menjadi dua permintaan, kegagalan di tengah meninggalkan susunan
     * yang separuh tersimpan.
     */
    public function reorder(Request $request, Course $course): RedirectResponse
    {
        $this->pastikanBolehMengelola($course);

        $validated = $request->validate([
            'modules' => ['present', 'array'],
            'modules.*.id' => ['required', 'integer'],
            'modules.*.lessons' => ['present', 'array'],
            'modules.*.lessons.*' => ['integer'],
        ]);

        /** @var list<array{id: int, lessons: list<int>}> $payload */
        $payload = $validated['modules'];

        $this->assertBelongsToCourse($course, $payload);

        DB::transaction(function () use ($payload): void {
            foreach ($payload as $moduleIndex => $module) {
                CourseModule::whereKey($module['id'])->update(['sort_order' => $moduleIndex]);

                foreach ($module['lessons'] as $lessonIndex => $lessonId) {
                    Lesson::whereKey($lessonId)->update([
                        'course_module_id' => $module['id'],
                        'sort_order' => $lessonIndex,
                    ]);
                }
            }
        });

        return back()->with('success', 'Urutan disimpan.');
    }

    /**
     * Seluruh id yang dikirim wajib milik course ini.
     *
     * Tanpa pemeriksaan ini, susunan yang dikirim dapat menarik modul atau
     * pelajaran milik kelas lain ke dalam kelas ini — permintaannya sah
     * secara bentuk, dan tidak ada yang menolaknya.
     *
     * @param  list<array{id: int, lessons: list<int>}>  $payload
     *
     * @throws ValidationException
     */
    private function assertBelongsToCourse(Course $course, array $payload): void
    {
        $moduleIds = array_column($payload, 'id');
        $lessonIds = array_merge(...array_column($payload, 'lessons')) ?: [];

        $ownModules = CourseModule::where('course_id', $course->getKey())
            ->pluck('id')
            ->all();

        if (array_diff($moduleIds, $ownModules) !== []) {
            throw ValidationException::withMessages([
                'modules' => 'Ada modul yang bukan milik kelas ini.',
            ]);
        }

        $ownLessons = Lesson::whereIn('course_module_id', $ownModules)->pluck('id')->all();

        if (array_diff($lessonIds, $ownLessons) !== []) {
            throw ValidationException::withMessages([
                'modules' => 'Ada pelajaran yang bukan milik kelas ini.',
            ]);
        }
    }
}
