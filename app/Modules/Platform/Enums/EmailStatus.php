<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Enums;

/**
 * Status pengiriman email, mengikuti peristiwa webhook kirim.id.
 *
 * Peristiwa `open`, `click`, dan `unsubscribe` tidak pernah muncul untuk
 * kita: seluruh email operasional bertipe transactional, yang menurut
 * dokumentasi dikirim tanpa pelacakan.
 */
enum EmailStatus: string
{
    case Queued = 'queued';
    case Delivered = 'delivered';
    case Bounced = 'bounced';
    case Complained = 'complained';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Dalam Antrean',
            self::Delivered => 'Terkirim',
            self::Bounced => 'Memantul',
            self::Complained => 'Dilaporkan Spam',
            self::Failed => 'Gagal',
            self::Skipped => 'Dilewati',
        };
    }

    /**
     * Status yang menandakan email tidak sampai ke peserta dan perlu
     * ditindaklanjuti staf.
     */
    public function needsAttention(): bool
    {
        return in_array($this, [self::Bounced, self::Complained, self::Failed], true);
    }
}
