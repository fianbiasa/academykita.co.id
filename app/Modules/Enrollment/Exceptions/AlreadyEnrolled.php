<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Exceptions;

use RuntimeException;

class AlreadyEnrolled extends RuntimeException
{
    public static function inBatch(string $code): self
    {
        return new self("Anda sudah terdaftar pada batch {$code}.");
    }
}
