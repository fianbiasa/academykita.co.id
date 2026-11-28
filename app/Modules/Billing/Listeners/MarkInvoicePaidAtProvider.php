<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Jobs\MarkExternalInvoicePaid;

/**
 * Meneruskan pelunasan ke penyedia invoice.
 *
 * Dipasang pada event alih-alih di dalam VerifyManualPayment agar jalur
 * pembayaran lain — gateway, pelunasan manual oleh staf — ikut tercakup
 * tanpa perlu diingat satu per satu.
 */
class MarkInvoicePaidAtProvider
{
    public function handle(PaymentSucceeded $event): void
    {
        if ($event->payment->external_invoice_id === null) {
            return;
        }

        MarkExternalInvoicePaid::dispatch($event->payment->id);
    }
}
