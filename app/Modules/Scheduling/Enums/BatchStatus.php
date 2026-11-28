<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Enums;

enum BatchStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Running = 'running';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Open => 'Pendaftaran Dibuka',
            self::Closed => 'Pendaftaran Ditutup',
            self::Running => 'Sedang Berjalan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Batch yang boleh tampil di halaman publik.
     */
    public function isPubliclyVisible(): bool
    {
        return in_array($this, [self::Open, self::Closed, self::Running], true);
    }

    public function acceptsRegistration(): bool
    {
        return $this === self::Open;
    }
}
