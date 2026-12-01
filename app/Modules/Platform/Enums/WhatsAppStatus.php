<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Enums;

enum WhatsAppStatus: string
{
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    /**
     * Dilewati, bukan gagal.
     *
     * Integrasi yang belum diisi atau sengaja dimatikan bukan kegagalan
     * pengiriman — membedakannya membuat laporan staf tidak dipenuhi
     * "gagal" yang sebenarnya tidak pernah dicoba.
     */
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Terkirim',
            self::Delivered => 'Sampai',
            self::Read => 'Dibaca',
            self::Failed => 'Gagal',
            self::Skipped => 'Dilewati',
        };
    }
}
