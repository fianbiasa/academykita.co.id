<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class VerifyManualPayment
{
    /**
     * Menyetujui bukti transfer dan melunasi tagihan.
     *
     * Setelah lunas, event PaymentSucceeded dipancarkan. Billing sendiri
     * tidak tahu apa yang dibayar; modul pemilik objeknya yang menindaklanjuti.
     */
    public function approve(PaymentProof $proof, User $reviewer): Payment
    {
        return DB::transaction(function () use ($proof, $reviewer): Payment {
            $payment = Payment::whereKey($proof->payment_id)->lockForUpdate()->firstOrFail();

            $proof->update([
                'status' => ReviewStatus::Approved,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ]);

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'verified_by' => $reviewer->getKey(),
            ]);

            PaymentSucceeded::dispatch($payment);

            return $payment;
        });
    }

    public function reject(PaymentProof $proof, User $reviewer, string $reason): Payment
    {
        return DB::transaction(function () use ($proof, $reviewer, $reason): Payment {
            $payment = Payment::whereKey($proof->payment_id)->lockForUpdate()->firstOrFail();

            $proof->update([
                'status' => ReviewStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ]);

            // Kembali ke "menunggu pembayaran" agar peserta dapat mengunggah
            // bukti yang benar.
            $payment->update(['status' => PaymentStatus::Pending]);

            return $payment;
        });
    }
}
