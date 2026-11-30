<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terbit',
            self::Closed => 'Pendaftaran Ditutup',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Tampil di halaman publik.
     *
     * Event yang sudah selesai tetap tampil — di arsip — karena menjadi
     * bukti rekam jejak KITA. Yang dibatalkan ikut tampil agar orang
     * yang memegang tautannya tahu alasannya, bukan menghadapi 404.
     */
    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }

    /**
     * Masih menerima pendaftar baru.
     */
    public function acceptsRegistration(): bool
    {
        return $this === self::Published;
    }
}
