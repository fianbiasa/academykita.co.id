<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Exceptions;

use RuntimeException;

class KirimRequestFailed extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $errors
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly array $errors = [],
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message, $statusCode);
    }

    /**
     * Galat yang tidak boleh diulang otomatis: kunci salah, scope kurang,
     * modul belum aktif, atau isian tidak lolos validasi. Mengulangnya hanya
     * menghabiskan kuota tanpa pernah berhasil.
     */
    public function isPermanent(): bool
    {
        return in_array($this->statusCode, [400, 401, 403, 404, 409, 422], true);
    }
}
