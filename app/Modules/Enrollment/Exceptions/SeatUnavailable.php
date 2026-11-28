<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Exceptions;

use RuntimeException;

class SeatUnavailable extends RuntimeException
{
    public static function forFullBatch(string $code): self
    {
        return new self("Kuota batch {$code} sudah penuh.");
    }

    public static function forClosedRegistration(string $code): self
    {
        return new self("Pendaftaran batch {$code} sudah ditutup.");
    }
}
