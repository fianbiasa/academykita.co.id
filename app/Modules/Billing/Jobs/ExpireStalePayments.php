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
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Menutup tagihan yang sudah lewat batas waktunya.
 *
 * Payment::isExpired() sudah menghitung kedaluwarsa, tetapi perhitungan itu
 * hanya hidup di PHP dan statusnya baru benar-benar berubah bila peserta
 * kebetulan membuka halaman pembayaran. Tanpa penutupan terjadwal, laporan
 * dan filter staf terus menampilkan tagihan basi sebagai "menunggu
 * pembayaran".
 *
 * Tagihan yang bukti transfernya sedang menunggu verifikasi TIDAK ikut
 * ditutup: peserta sudah membayar, keterlambatan ada di pihak kami.
 */
class ExpireStalePayments implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(): int
    {
        $expired = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update([
                'status' => PaymentStatus::Expired,
                'updated_at' => now(),
            ]);

        if ($expired > 0) {
            Log::info('Tagihan kedaluwarsa ditutup.', ['jumlah' => $expired]);
        }

        return $expired;
    }
}
