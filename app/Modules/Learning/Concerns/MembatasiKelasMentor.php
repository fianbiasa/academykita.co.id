<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Concerns;

use App\Modules\Learning\Models\Course;

/**
 * Mentor hanya boleh menyentuh kelas yang ia buat sendiri.
 *
 * Kewenangan mentor atas KUIS ditelusuri lewat batch — kelas → skema →
 * batch → pengajarnya — tetapi penyaringan itu tidak dapat dipakai di
 * sini: Learning tidak boleh mengimpor Scheduling. Yang dipakai adalah
 * `courses.created_by`, yang murni milik modul ini.
 *
 * Pembatasannya juga masuk akal dengan sendirinya. Menyusun kuis
 * sebuah kelas adalah mengajar; mengubah judul, harga, dan penerbitan
 * kelas milik lembaga adalah mengelola. Mentor melakukan yang pertama
 * pada kelas mana pun yang ia ampu, dan yang kedua hanya pada kelas
 * yang ia buat sendiri.
 */
trait MembatasiKelasMentor
{
    protected function pastikanBolehMengelola(?Course $course): void
    {
        abort_if($course === null, 404);

        $pengguna = request()->user();

        if ($pengguna === null || ! $pengguna->isMentor()) {
            return;
        }

        abort_unless((int) $course->created_by === (int) $pengguna->id, 403);
    }
}
