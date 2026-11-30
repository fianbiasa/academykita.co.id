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

            /*
             * Tagihan yang sudah lunas tidak dilunasi ulang.
             *
             * Satu tagihan kerap punya lebih dari satu bukti — peserta
             * yang salah unggah mengunggah lagi tanpa menghapus yang
             * pertama — dan staf meninjau keduanya. Tanpa penjagaan ini,
             * persetujuan kedua menimpa waktu pelunasan dan memancarkan
             * PaymentSucceeded sekali lagi; pendengarnya melaporkan
             * konversi dan melunasi invoice eksternal dua kali.
             *
             * Buktinya tetap ditandai disetujui: staf memang menyatakan
             * bukti itu sah, dan itu catatan yang benar.
             *
             * Jalur gateway sudah lama menjaga hal yang sama di
             * RecordGatewayCallback::resolve().
             */
            if ($payment->status === PaymentStatus::Paid) {
                return $payment;
            }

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

            /*
             * Hanya tagihan yang BELUM lunas yang dibuka kembali.
             *
             * Menolak satu bukti yang salah pada tagihan yang sudah lunas
             * lewat bukti lain adalah tindakan wajar, dan dulu tindakan itu
             * mengembalikan tagihannya ke "menunggu pembayaran" — padahal
             * uangnya sudah masuk dan paid_at tetap terisi. Tagihan itu
             * muncul lagi di dasbor peserta dan di antrean pengingat;
             * peserta yang sudah membayar ditagih ulang, lalu membayar dua
             * kali.
             */
            if (! $payment->status->isSettled()) {
                $payment->update(['status' => PaymentStatus::Pending]);
            }

            return $payment;
        });
    }
}
