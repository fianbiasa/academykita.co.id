<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * Membersihkan HTML yang ditulis staf lewat editor sebelum disimpan.
 */
interface HtmlSanitizer
{
    public function clean(?string $html): ?string;
}
