<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Enums;

enum EventType: string
{
    case Seminar = 'seminar';
    case Workshop = 'workshop';
    case Webinar = 'webinar';
    case Gathering = 'gathering';

    public function label(): string
    {
        return match ($this) {
            self::Seminar => 'Seminar',
            self::Workshop => 'Workshop',
            self::Webinar => 'Webinar',
            self::Gathering => 'Gathering',
        };
    }
}
