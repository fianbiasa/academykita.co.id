<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Exceptions;

class QrisRequestFailed extends GatewayRequestFailed
{
    /**
     * Pesan galat per kolom dari jawaban 422.
     *
     * Disimpan terpisah dari pesan utama agar penyebab sebenarnya —
     * "nominal melebihi batas", bukan sekadar "permintaan gagal" —
     * ikut tercatat di log.
     *
     * @var array<string, list<string>>
     */
    public array $errors = [];
}
