<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Participant;

use App\Modules\Learning\Actions\RecordLessonProgress;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonNote;
use App\Modules\Learning\Services\CourseAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LessonProgressController
{
    public function __construct(
        private readonly CourseAccess $access,
        private readonly RecordLessonProgress $record,
    ) {}

    public function store(Request $request, Lesson $lesson): RedirectResponse
    {
        abort_unless($request->user()->can('view', $lesson), 403);

        $validated = $request->validate([
            'position_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'completed' => ['boolean'],
        ]);

        $course = $lesson->module?->course;
        abort_if($course === null, 404);

        $enrollment = $this->access->enrollmentFor($request->user(), $course);

        /*
         * Pelajaran pratinjau dapat dibuka tanpa akses kelas. Progresnya
         * tidak dicatat — tidak ada baris akses yang menampungnya, dan
         * membuatkan satu di sini berarti pratinjau diam-diam menjadi
         * pendaftaran.
         */
        if ($enrollment === null) {
            return back();
        }

        $this->record->handle(
            $enrollment,
            $lesson,
            $validated['position_seconds'] ?? null,
            (bool) ($validated['completed'] ?? false),
        );

        return back();
    }

    public function note(Request $request, Lesson $lesson): RedirectResponse
    {
        abort_unless($request->user()->can('view', $lesson), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        LessonNote::updateOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->getKey()],
            ['body' => $validated['body']],
        );

        return back()->with('success', 'Catatan disimpan.');
    }
}
