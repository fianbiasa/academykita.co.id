<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\OperationalMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Mengingatkan peserta yang tagihannya mendekati jatuh tempo.
 *
 * Penjadwal berdetak berkali-kali di dalam rentang yang sama, sehingga
 * `reminder_sent_at` dipakai agar tiap tagihan hanya diingatkan sekali.
 * Penandanya ditulis sebelum email diantrekan: satu pengingat yang hilang
 * karena antrean gagal jauh lebih ringan akibatnya daripada peserta yang
 * dihujani email sama setiap jam.
 */
class SendPaymentDueReminders implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Dikirim sehari sebelum batas waktu. Lebih awal membuat pengingatnya
     * terasa belum perlu; lebih mepet membuat peserta tidak sempat
     * mengurus transfernya.
     */
    public const LEAD_HOURS = 24;

    public function handle(OperationalMail $mail): int
    {
        $sent = 0;

        Payment::query()
            ->with('payer')
            ->where('status', PaymentStatus::Pending)
            ->whereNull('reminder_sent_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addHours(self::LEAD_HOURS))
            ->each(function (Payment $payment) use ($mail, &$sent): void {
                $payer = $payment->payer;

                if ($payer === null) {
                    return;
                }

                $payment->forceFill(['reminder_sent_at' => now()])->save();

                $mail->queue(
                    to: $payer->email,
                    subject: "Pengingat: tagihan {$payment->invoice_number} segera jatuh tempo",
                    heading: 'Tagihan Anda segera jatuh tempo',
                    view: 'emails.payment-due',
                    data: [
                        'participantName' => $payer->name,
                        'invoiceNumber' => $payment->invoice_number,
                        'totalAmount' => 'Rp '.number_format((float) $payment->total_amount, 0, ',', '.'),
                        'dueAt' => $payment->expires_at?->translatedFormat('j F Y, H:i') ?? '-',
                    ],
                    actionUrl: route('peserta.payments.show', $payment),
                    actionLabel: 'Lihat Tagihan',
                    idempotencyKey: "payment-due-{$payment->id}",
                    purpose: 'payment.due',
                    related: $payment,
                );

                $sent++;
            });

        return $sent;
    }
}
