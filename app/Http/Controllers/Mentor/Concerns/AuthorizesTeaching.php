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
 * Menjawab: bolehkah orang ini mengelola kelas tersebut?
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
        /*
         * Owner dan Staf menjangkau seluruh kelas.
         *
         * Penelusuran di bawah hanya menemukan mentor lewat batch,
         * sehingga kelas yang skemanya belum punya batch berpengajar —
         * atau kelas mandiri tanpa skema sama sekali — tidak dapat
         * disentuh siapa pun. Kuisnya mustahil disusun, esainya
         * mustahil dinilai, dan peserta yang mengerjakannya menunggu
         * penilaian selamanya. Tidak ada pesan apa pun yang
         * menjelaskan itu; menu kuis sekadar tampak kosong.
         */
        if ($mentor->isOwner() || $mentor->isStaff()) {
            return true;
        }

        /*
         * Kelas yang dibuat mentor itu sendiri selalu miliknya.
         *
         * Tanpa baris ini, mentor membuat kelas lalu seketika
         * kehilangan hak menyusun kuisnya: penelusuran di bawah hanya
         * menemukan kelas lewat batch, dan kelas yang baru saja lahir
         * belum tentu bertaut skema — apalagi punya batch.
         */
        if ((int) $course->created_by === (int) $mentor->getKey()) {
            return true;
        }

        $schemeId = $course->training_scheme_id;

        /*
         * Kelas yang berdiri sendiri tanpa skema tidak punya batch, jadi
         * tidak ada mentor yang dapat diklaim mengampunya — kecuali
         * pembuatnya sendiri, yang sudah ditangani di atas.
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
        if ($mentor->isOwner() || $mentor->isStaff()) {
            return array_values(array_map(intval(...), Course::pluck('id')->all()));
        }

        $schemeIds = Batch::query()
            ->whereHas('mentors', fn ($q) => $q->whereKey($mentor->getKey()))
            ->pluck('training_scheme_id')
            ->filter()
            ->unique()
            ->all();

        return array_values(array_map(
            intval(...),
            Course::query()
                ->where('created_by', $mentor->getKey())
                ->when(
                    $schemeIds !== [],
                    fn ($q) => $q->orWhereIn('training_scheme_id', $schemeIds),
                )
                ->pluck('id')
                ->all(),
        ));
    }
}
