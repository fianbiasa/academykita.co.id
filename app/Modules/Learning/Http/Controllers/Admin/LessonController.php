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
use App\Modules\Learning\Http\Requests\StoreLessonRequest;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;

class LessonController
{
    use MembatasiKelasMentor;

    public function __construct(private readonly PrivateFileStorage $files) {}

    public function store(StoreLessonRequest $request, CourseModule $module): RedirectResponse
    {
        $this->pastikanBolehMengelola($module->course);

        $module->lessons()->create($this->payload($request, null) + [
            'sort_order' => (int) $module->lessons()->max('sort_order') + 1,
        ]);

        return back()->with('success', 'Pelajaran ditambahkan.');
    }

    public function update(StoreLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->pastikanBolehMengelola($lesson->module?->course);

        $lesson->update($this->payload($request, $lesson));

        return back()->with('success', 'Pelajaran diperbarui.');
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        $this->pastikanBolehMengelola($lesson->module?->course);

        $lesson->delete();

        return back()->with('success', 'Pelajaran dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(StoreLessonRequest $request, ?Lesson $lesson): array
    {
        $data = $request->validated();
        unset($data['attachment']);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $this->files->store(
                $request->file('attachment'),
                'kelas/lampiran',
            );
        }

        /*
         * Kolom milik tipe lain dikosongkan. Pelajaran yang pernah bertipe
         * video lalu diubah menjadi teks akan tetap membawa tautan
         * videonya, dan pemutar di sisi peserta memilih tampilannya
         * berdasarkan kolom yang terisi — bukan hanya berdasarkan tipe.
         */
        $type = LessonType::from((string) $data['type']);

        return $data + match ($type) {
            LessonType::Video => ['content' => null, 'external_url' => null],
            LessonType::Text => [
                'video_provider' => null, 'video_url' => null,
                'video_path' => null, 'external_url' => null,
            ],
            LessonType::Pdf => [
                'content' => null, 'video_provider' => null,
                'video_url' => null, 'video_path' => null, 'external_url' => null,
            ],
            LessonType::Link, LessonType::Live => [
                'content' => null, 'video_provider' => null,
                'video_url' => null, 'video_path' => null,
            ],
        };
    }
}
