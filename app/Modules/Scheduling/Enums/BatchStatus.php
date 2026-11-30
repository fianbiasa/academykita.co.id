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

    /**
     * Label yang terbaca pengunjung, diambil dari kamus dwibahasa.
     *
     * Kunci daunnya adalah nilai enum ini sendiri, sehingga sebuah case
     * baru hanya perlu ditambahkan di satu tempat — bukan di sini dan di
     * berkas lang, di mana yang kedua mudah tertinggal.
     */
    public function label(): string
    {
        return __('ui.enums.batch_status.'.$this->value);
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
