<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;

class SubmitPaymentProof
{
    public function __construct(private readonly PrivateFileStorage $storage) {}

    /**
     * @param  array{sender_name: string, sender_bank?: ?string, transferred_at?: ?string, amount?: ?float}  $details
     */
    public function handle(Payment $payment, UploadedFile $file, array $details): PaymentProof
    {
        if ($payment->status->isSettled()) {
            throw new LogicException("Tagihan {$payment->invoice_number} sudah lunas.");
        }

        return DB::transaction(function () use ($payment, $file, $details): PaymentProof {
            $proof = PaymentProof::create([
                'payment_id' => $payment->getKey(),
                'file_path' => $this->storage->store($file, "pembayaran/{$payment->id}"),
                'original_name' => $file->getClientOriginalName(),
                'sender_name' => $details['sender_name'],
                'sender_bank' => $details['sender_bank'] ?? null,
                'transferred_at' => $details['transferred_at'] ?? null,
                'amount' => $details['amount'] ?? null,
                'status' => ReviewStatus::Pending,
            ]);

            // Tagihan berpindah ke antrean verifikasi, bukan langsung lunas.
            // Pelunasan hanya terjadi lewat keputusan staf.
            $payment->update(['status' => PaymentStatus::AwaitingVerification]);

            return $proof;
        });
    }
}
