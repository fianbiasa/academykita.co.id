<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\ConversionTracker;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Melaporkan pelunasan sebagai konversi ke penyedia pemasaran.
 *
 * Halaman tagihan peserta juga melaporkan konversi dari sisi peramban,
 * yang lebih akurat karena membawa ID pesan yang benar-benar diklik. Job
 * ini adalah jaringnya: pembayaran transfer manual baru dinyatakan lunas
 * oleh staf berjam-jam kemudian, dan peserta sering tidak pernah membuka
 * lagi halaman itu. Keduanya memakai nomor invoice yang sama sebagai
 * `order_id`, dan kirim.id tidak menghitung `order_id` yang sama dua kali.
 */
class ReportConversion implements ShouldQueue
{
    use Queueable;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public int $tries = 4;

    public function __construct(private readonly int $paymentId) {}

    public function handle(ConversionTracker $tracker): void
    {
        if (! $tracker->isConfigured()) {
            return;
        }

        $payment = Payment::with('payable')->find($this->paymentId);

        // Pelunasan bisa dibatalkan sebelum job sempat berjalan. Melaporkan
        // pendapatan yang sudah ditarik kembali akan mengotori laporan
        // pemasaran, dan tidak ada cara membatalkan konversi di kirim.id.
        if ($payment === null || $payment->status !== PaymentStatus::Paid) {
            return;
        }

        $payable = $payment->payable;
        $payer = $payment->payer;

        if (! $payable instanceof Invoiceable || $payer === null) {
            return;
        }

        $email = $payable->invoiceCustomer($payer)['email'] ?? null;

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            $tracker->record(
                amount: (int) round((float) $payment->total_amount),
                email: $email,
                orderId: $payment->invoice_number,
            );
        } catch (KirimRequestFailed $exception) {
            // 4xx tidak akan berubah hasilnya bila diulang — payload kita
            // yang keliru, bukan layanannya yang sedang terganggu.
            if ($exception->statusCode >= 400 && $exception->statusCode < 500 && $exception->statusCode !== 429) {
                Log::warning('Pelaporan konversi ditolak kirim.id.', [
                    'payment' => $payment->invoice_number,
                    'status' => $exception->statusCode,
                    'message' => $exception->getMessage(),
                ]);

                $this->fail($exception);

                return;
            }

            throw $exception;
        }
    }
}
