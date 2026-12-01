<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Exceptions;

use RuntimeException;

class WaSendRequestFailed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    /**
     * Kegagalan yang tidak akan berubah hasilnya bila diulang.
     *
     * 401 kunci salah, 402 masa aktif habis, 403 akun ditangguhkan, 404
     * nama session keliru, 422 nomornya tidak sah atau tidak terdaftar di
     * WhatsApp. Semuanya menuntut tangan manusia, bukan percobaan ulang.
     *
     * 429 SENGAJA tidak termasuk: itu batas laju, dan penyedianya bahkan
     * menyebutkan berapa detik harus menunggu.
     */
    public function isPermanent(): bool
    {
        return in_array($this->statusCode, [400, 401, 402, 403, 404, 409, 422], true);
    }
}
