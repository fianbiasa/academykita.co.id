<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\InvoiceIssuer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Menandai invoice di kirim.id sebagai lunas.
 *
 * kirim.id tidak punya webhook pembayaran untuk invoice, jadi sistem kita
 * yang memegang kebenarannya: staf memverifikasi bukti transfer, lalu
 * kirim.id diberi tahu. Kegagalan di sini tidak mengubah status pembayaran
 * yang sudah lunas di basis data kita.
 */
class MarkExternalInvoicePaid implements ShouldQueue
{
    use Queueable;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public int $tries = 4;

    public function __construct(private readonly int $paymentId) {}

    public function handle(InvoiceIssuer $issuer): void
    {
        if (! $issuer->isConfigured()) {
            /*
             * Alasannya sama dengan IssueExternalInvoice: pelunasan yang
             * tidak pernah sampai ke kirim.id membuat invoice di sana
             * tetap berstatus belum dibayar, dan sebelum baris ini tidak
             * ada jejak apa pun yang menandakannya.
             */
            Log::warning('Pelunasan invoice tidak dikirim: integrasi kirim.id belum dikonfigurasi.', [
                'payment_id' => $this->paymentId,
            ]);

            return;
        }

        $invoiceId = Payment::whereKey($this->paymentId)->value('external_invoice_id');

        if ($invoiceId === null) {
            return;
        }

        if (! $issuer->markPaid((int) $invoiceId)) {
            return;
        }

        /*
         * Dikirim ulang setelah ditandai lunas.
         *
         * Menandai lunas hanya mengubah status di kirim.id; tidak ada
         * surat apa pun yang berangkat. Peserta menerima invoice tagihan
         * saat terbit, lalu tidak pernah menerima versi lunasnya — dan
         * dokumen itulah yang ia butuhkan untuk klaim ke kantornya.
         */
        $issuer->send(
            (int) $invoiceId,
            note: 'Invoice ini sudah LUNAS. Terima kasih atas pembayarannya.',
        );
    }
}
