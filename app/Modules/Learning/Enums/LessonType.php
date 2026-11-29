<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Enums;

enum LessonType: string
{
    case Video = 'video';
    case Text = 'text';
    case Pdf = 'pdf';
    case Link = 'link';

    /** Sesi langsung terjadwal — tautannya baru berguna pada waktunya. */
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Video',
            self::Text => 'Teks',
            self::Pdf => 'PDF',
            self::Link => 'Tautan',
            self::Live => 'Sesi Langsung',
        };
    }

    /**
     * Hanya pelajaran video yang punya posisi tonton untuk dilanjutkan.
     */
    public function tracksPosition(): bool
    {
        return $this === self::Video;
    }
}
