<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * API publik modul Platform untuk mencatat jejak audit.
 *
 * Yang dicatat hanyalah tindakan yang menyangkut uang, kelulusan,
 * identitas, atau kewenangan — bukan setiap perubahan model. Jejak yang
 * mencatat segalanya tidak terbaca ketika benar-benar dibutuhkan.
 */
interface ActivityRecorder
{
    /**
     * @param  string  $action  Nama tindakan bertitik, mis. 'payment.verified'
     * @param  array<string, mixed>  $properties  Nilai sebelum/sesudah. JANGAN memuat rahasia.
     */
    public function record(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
    ): void;
}
