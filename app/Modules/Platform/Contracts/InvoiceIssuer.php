<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * Penerbitan invoice ke penyedia luar.
 *
 * Kembaliannya berisi tautan publik dan PDF, yang disimpan pada tagihan
 * kita sendiri agar peserta dapat mengunduhnya.
 */
interface InvoiceIssuer
{
    /**
     * @param  array{name: string, email?: ?string, phone?: ?string, company?: ?string, address?: ?string}  $customer
     * @param  list<array{name: string, qty: float|int, price: int, unit?: ?string, description?: ?string}>  $items
     * @return array{id: int, number: string, status: string, public_url: ?string, pdf_url: ?string}|null
     */
    public function create(
        array $customer,
        array $items,
        string $issueDate,
        ?string $dueDate = null,
        ?string $number = null,
        ?string $notes = null,
    ): ?array;

    /**
     * Mengirim invoice lewat email beserta lampiran PDF-nya.
     */
    public function send(int $invoiceId, ?string $to = null, ?string $note = null): bool;

    public function markPaid(int $invoiceId): bool;

    public function isConfigured(): bool;
}
