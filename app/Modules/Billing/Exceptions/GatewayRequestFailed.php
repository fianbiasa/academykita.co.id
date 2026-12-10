<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Exceptions;

use RuntimeException;

/**
 * Permintaan ke payment gateway mana pun yang tidak berhasil.
 *
 * Induk bersama, bukan kemewahan: halaman tagihan dan pekerjaan
 * rekonsiliasi harus menangkap kegagalan gateway TANPA tahu penyedia mana
 * yang sedang dipakai. Sebelum kelas ini ada, keduanya menangkap
 * DuitkuRequestFailed secara harfiah — sehingga penyedia kedua yang
 * sedang bermasalah menjatuhkan seluruh halaman tagihan.
 */
abstract class GatewayRequestFailed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $providerCode = null,
    ) {
        parent::__construct($message);
    }
}
