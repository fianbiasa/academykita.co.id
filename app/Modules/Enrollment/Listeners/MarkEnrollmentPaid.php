<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Support\Facades\DB;

/**
 * Memindahkan pendaftaran ke status "sudah dibayar" setelah tagihannya lunas.
 *
 * Arah ketergantungannya satu arah: Enrollment mendengarkan Billing, bukan
 * sebaliknya. Dengan begitu Billing tetap dapat melayani pembayaran event
 * nanti tanpa perubahan apa pun.
 */
class MarkEnrollmentPaid
{
    public function handle(PaymentSucceeded $event): void
    {
        $payment = $event->payment;

        if ($payment->payable_type !== (new Enrollment)->getMorphClass()) {
            return;
        }

        DB::transaction(function () use ($payment): void {
            $enrollment = Enrollment::whereKey($payment->payable_id)->lockForUpdate()->first();

            if ($enrollment?->status === EnrollmentStatus::PendingPayment) {
                $enrollment->transitionTo(EnrollmentStatus::Paid);
            }
        });
    }
}
