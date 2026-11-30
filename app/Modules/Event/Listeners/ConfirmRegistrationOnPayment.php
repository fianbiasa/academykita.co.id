<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\EventRegistration;
use Illuminate\Support\Facades\DB;

/**
 * Mengonfirmasi pendaftaran event setelah tiketnya dibayar.
 *
 * Arahnya satu: Event mendengarkan Billing, bukan sebaliknya. Billing
 * tidak perlu tahu bahwa event ada — `payments.payable` polimorfik yang
 * menunjuk balik.
 */
class ConfirmRegistrationOnPayment
{
    public function handle(PaymentSucceeded $event): void
    {
        $payment = $event->payment;

        if ($payment->payable_type !== (new EventRegistration)->getMorphClass()) {
            return;
        }

        DB::transaction(function () use ($payment): void {
            $registration = EventRegistration::whereKey($payment->payable_id)
                ->lockForUpdate()
                ->first();

            /*
             * Hanya pendaftaran yang masih "terdaftar" yang dinaikkan.
             * Yang sudah hadir tidak diturunkan kembali menjadi
             * "terkonfirmasi" oleh callback yang datang terlambat, dan
             * yang dibatalkan tidak dihidupkan lagi oleh pembayaran yang
             * seharusnya direfund.
             */
            if ($registration?->status === EventRegistrationStatus::Registered) {
                $registration->update(['status' => EventRegistrationStatus::Confirmed]);
            }
        });
    }
}
