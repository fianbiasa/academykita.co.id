<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Jobs\ReportConversion;

/**
 * Meneruskan pelunasan ke pelacakan konversi.
 *
 * Dipasang pada event, bukan di dalam VerifyManualPayment, agar jalur
 * pembayaran lain ikut tercakup tanpa perlu diingat satu per satu.
 */
class ReportConversionToProvider
{
    public function handle(PaymentSucceeded $event): void
    {
        ReportConversion::dispatch($event->payment->id);
    }
}
