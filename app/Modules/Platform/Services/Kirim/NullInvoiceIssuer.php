<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\InvoiceIssuer;

/**
 * Pengganti penerbitan invoice saat integrasi belum dikonfigurasi.
 */
class NullInvoiceIssuer implements InvoiceIssuer
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function create(
        array $customer,
        array $items,
        string $issueDate,
        ?string $dueDate = null,
        ?string $number = null,
        ?string $notes = null,
    ): ?array {
        return null;
    }

    public function send(int $invoiceId, ?string $to = null, ?string $note = null): bool
    {
        return false;
    }

    public function markPaid(int $invoiceId): bool
    {
        return false;
    }
}
