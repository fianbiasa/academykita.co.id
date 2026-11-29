<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Admin;

use App\Modules\Learning\Http\Requests\StoreCourseModuleRequest;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use Illuminate\Http\RedirectResponse;

class CourseModuleController
{
    public function store(StoreCourseModuleRequest $request, Course $course): RedirectResponse
    {
        $course->modules()->create($request->validated() + [
            // Modul baru selalu di urutan terakhir; penyusunnya yang
            // memindahkannya, bukan form penambahan.
            'sort_order' => (int) $course->modules()->max('sort_order') + 1,
        ]);

        return back()->with('success', 'Modul ditambahkan.');
    }

    public function update(StoreCourseModuleRequest $request, CourseModule $module): RedirectResponse
    {
        $module->update($request->validated());

        return back()->with('success', 'Modul diperbarui.');
    }

    public function destroy(CourseModule $module): RedirectResponse
    {
        // Pelajarannya ikut terhapus lewat cascade basis data.
        $module->delete();

        return back()->with('success', 'Modul dan seluruh pelajarannya dihapus.');
    }
}
