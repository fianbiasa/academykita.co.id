<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Exceptions;

use RuntimeException;

/**
 * Pesannya ditulis untuk dibaca calon pendaftar, bukan untuk log:
 * kalimatnya langsung ditampilkan di bawah kolom formulir.
 */
class EventRegistrationRejected extends RuntimeException
{
    public static function becauseFull(string $title): self
    {
        return new self("Kuota {$title} sudah penuh.");
    }

    public static function becauseClosed(string $title): self
    {
        return new self("Pendaftaran {$title} sudah ditutup.");
    }

    public static function becauseAlreadyRegistered(string $email): self
    {
        return new self("Email {$email} sudah terdaftar pada acara ini. Periksa kotak masuk Anda untuk e-tiketnya.");
    }
}
