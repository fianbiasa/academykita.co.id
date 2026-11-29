<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\ConversionTracker;

/**
 * Pengganti pelaporan konversi saat integrasi belum dikonfigurasi.
 */
class NullConversionTracker implements ConversionTracker
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function record(
        int $amount,
        ?string $email = null,
        ?string $orderId = null,
        ?string $messageId = null,
    ): ?array {
        return null;
    }
}
