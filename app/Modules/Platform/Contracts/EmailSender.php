<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * Pengiriman email transaksional.
 */
interface EmailSender
{
    /**
     * @param  array<string, scalar|null>  $metadata
     * @param  list<array{filename: string, content: string, content_type?: string}>  $attachments
     * @return string|null Pengenal pesan dari penyedia, null bila tidak dikirim
     */
    public function send(
        string $to,
        string $subject,
        string $html,
        ?string $idempotencyKey = null,
        array $metadata = [],
        array $attachments = [],
    ): ?string;

    /**
     * Apakah pengiriman email benar-benar aktif.
     */
    public function isConfigured(): bool;
}
