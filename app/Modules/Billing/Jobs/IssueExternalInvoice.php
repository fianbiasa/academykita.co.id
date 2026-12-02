<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\InvoiceIssuer;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Menerbitkan invoice di kirim.id untuk sebuah tagihan.
 *
 * Dijalankan di antrean dengan sengaja. Penerbitan invoice adalah
 * pelengkap: peserta sudah menerima instruksi transfer dari sistem kita
 * sendiri, jadi layanan luar yang lambat atau sedang mati tidak boleh
 * membuat pendaftaran gagal.
 */
class IssueExternalInvoice implements ShouldQueue
{
    use Queueable;

    /**
     * Invoice tidak mendesak. Jeda yang melebar memberi ruang bila
     * kirim.id sedang bermasalah, dan kuota 60 permintaan per menit per
     * kunci tidak layak dihabiskan untuk percobaan ulang yang rapat.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public int $tries = 4;

    public function __construct(private readonly int $paymentId) {}

    public function handle(InvoiceIssuer $issuer): void
    {
        if (! $issuer->isConfigured()) {
            /*
             * Dicatat, bukan dilewati diam-diam. Tanpa kunci API kirim.id
             * tidak ada satu pun invoice yang terbit — dan sebelum baris
             * ini, tidak ada jejak apa pun yang menandakannya. Staf hanya
             * melihat tagihan tanpa tautan invoice dan tidak punya cara
             * mengetahui sebabnya.
             *
             * `warning`, bukan `info`: produksi berjalan dengan
             * LOG_LEVEL=warning dan tidak akan pernah menulis `info`.
             */
            Log::warning('Invoice tidak diterbitkan: integrasi kirim.id belum dikonfigurasi.', [
                'payment_id' => $this->paymentId,
            ]);

            return;
        }

        $payment = Payment::with('payable')->find($this->paymentId);

        if ($payment === null) {
            return;
        }

        // Satu tagihan hanya boleh punya satu invoice. Tanpa penjagaan ini,
        // percobaan ulang antrean akan menerbitkan invoice berganda untuk
        // pendaftaran yang sama.
        if ($payment->external_invoice_id !== null) {
            return;
        }

        $payable = $payment->payable;
        $payer = $payment->payer;

        /*
         * Dicatat, bukan dilewati diam-diam.
         *
         * Pembelian kelas online pernah berhenti persis di sini selama
         * berhari-hari: Course belum mengimplementasikan Invoiceable,
         * sehingga tidak ada invoice yang terbit dan tidak ada satu pun
         * jejak yang menerangkannya. Staf hanya melihat tagihan tanpa
         * tautan invoice, padahal pendaftaran dan tiket acara punya.
         */
        if (! $payable instanceof Invoiceable || $payer === null) {
            Log::warning('Invoice tidak diterbitkan: tagihan ini tidak dapat menjelaskan dirinya.', [
                'payment' => $payment->invoice_number,
                'payable' => $payment->payable_type,
                'alasan' => $payable instanceof Invoiceable ? 'pembayar tidak ditemukan' : 'payable bukan Invoiceable',
            ]);

            return;
        }

        try {
            $invoice = $issuer->create(
                customer: $payable->invoiceCustomer($payer),
                items: $payable->invoiceLineItems(),
                issueDate: ($payment->created_at ?? now())->toDateString(),
                dueDate: $payment->expires_at?->toDateString(),
                number: $payment->invoice_number,
                notes: $payable->invoiceNotes(),
            );
        } catch (KirimRequestFailed $exception) {
            // 4xx tidak akan berubah hasilnya bila diulang — payload kita
            // yang keliru, bukan layanannya yang sedang terganggu.
            if ($exception->statusCode >= 400 && $exception->statusCode < 500 && $exception->statusCode !== 429) {
                Log::warning('Penerbitan invoice ditolak kirim.id.', [
                    'payment' => $payment->invoice_number,
                    'status' => $exception->statusCode,
                    'message' => $exception->getMessage(),
                    'errors' => $exception->errors,
                ]);

                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        if ($invoice === null) {
            return;
        }

        $payment->update([
            'external_invoice_id' => $invoice['id'],
            'external_invoice_url' => $invoice['public_url'],
            'external_invoice_pdf_url' => $invoice['pdf_url'],
        ]);

        // Dokumentasi kirim.id hanya mengizinkan pengiriman ke email
        // pelanggan invoice itu sendiri; alamat lain membuat permintaan
        // ditolak seluruhnya.
        $issuer->send($invoice['id']);
    }
}
