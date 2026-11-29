<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor\Concerns;

use App\Modules\Learning\Models\Course;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;

/**
 * Menjawab: apakah mentor ini mengampu kelas tersebut?
 *
 * Mentor tidak ditautkan langsung ke kelas online, melainkan ke batch.
 * Kewenangannya karena itu ditelusuri: kelas → skema → batch yang
 * diampunya. Penelusuran itu menyentuh Learning dan Scheduling sekaligus,
 * sehingga tempatnya di composition root — modul Learning tidak boleh
 * mengimpor Scheduling, dan sebaliknya.
 */
trait AuthorizesTeaching
{
    protected function assertTeaches(User $mentor, ?Course $course): void
    {
        abort_if($course === null, 404);
        abort_unless($this->teaches($mentor, $course), 403);
    }

    protected function teaches(User $mentor, Course $course): bool
    {
        $schemeId = $course->training_scheme_id;

        /*
         * Kelas yang berdiri sendiri tanpa skema tidak punya batch, jadi
         * tidak ada mentor yang dapat diklaim mengampunya. Kelas seperti
         * itu disusun staf lewat area admin.
         */
        if ($schemeId === null) {
            return false;
        }

        return Batch::query()
            ->where('training_scheme_id', $schemeId)
            ->whereHas('mentors', fn ($q) => $q->whereKey($mentor->getKey()))
            ->exists();
    }

    /**
     * Id kelas yang diampu mentor ini.
     *
     * @return list<int>
     */
    protected function taughtCourseIds(User $mentor): array
    {
        $schemeIds = Batch::query()
            ->whereHas('mentors', fn ($q) => $q->whereKey($mentor->getKey()))
            ->pluck('training_scheme_id')
            ->filter()
            ->unique()
            ->all();

        if ($schemeIds === []) {
            return [];
        }

        return array_values(array_map(
            intval(...),
            Course::whereIn('training_scheme_id', $schemeIds)->pluck('id')->all(),
        ));
    }
}
