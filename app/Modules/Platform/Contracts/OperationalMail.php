<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * API publik modul Platform untuk mengantrekan email operasional.
 */
interface OperationalMail
{
    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     * @param  array<string, scalar|null>  $metadata
     */
    public function queue(
        string $to,
        string $subject,
        string $heading,
        string $view,
        array $data = [],
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
        ?string $purpose = null,
        ?object $related = null,
    ): void;
}
