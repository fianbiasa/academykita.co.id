<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\InvoiceIssuer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Menandai invoice di kirim.id sebagai lunas.
 *
 * kirim.id tidak punya webhook pembayaran untuk invoice, jadi sistem kita
 * yang memegang kebenarannya: staf memverifikasi bukti transfer, lalu
 * kirim.id diberi tahu. Kegagalan di sini tidak mengubah status pembayaran
 * yang sudah lunas di basis data kita.
 */
class MarkExternalInvoicePaid implements ShouldQueue
{
    use Queueable;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public int $tries = 4;

    public function __construct(private readonly int $paymentId) {}

    public function handle(InvoiceIssuer $issuer): void
    {
        if (! $issuer->isConfigured()) {
            return;
        }

        $invoiceId = Payment::whereKey($this->paymentId)->value('external_invoice_id');

        if ($invoiceId === null) {
            return;
        }

        $issuer->markPaid((int) $invoiceId);
    }
}
