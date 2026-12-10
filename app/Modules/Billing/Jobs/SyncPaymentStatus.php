<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Exceptions\GatewayRequestFailed;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentGatewayManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Menyamakan status tagihan gateway dengan keadaan sebenarnya di penyedia.
 *
 * Callback bisa hilang: server kita sempat mati, pekerja antrean menumpuk,
 * atau penyedia menyerah setelah beberapa kali percobaan. Bila itu terjadi,
 * peserta sudah membayar tetapi kursinya tidak pernah dikunci. Pekerjaan ini
 * menanyakan langsung dan menutup selisihnya.
 *
 * Arahnya sengaja satu arah: tagihan hanya boleh dinaikkan menjadi lunas.
 * Menurunkan status berdasarkan jawaban penyedia berisiko membatalkan
 * pembayaran yang sudah diverifikasi staf secara manual.
 */
class SyncPaymentStatus implements ShouldQueue
{
    use Queueable;

    /**
     * Tagihan yang baru dibuat dilewati. Peserta biasanya masih berada di
     * halaman pembayaran penyedianya, dan menanyakannya hanya
     * menghabiskan kuota — yang pada QRIS dibagi seluruh peserta
     * sekaligus, karena batasnya dihitung per alamat IP server kita.
     */
    public const MIN_AGE_MINUTES = 15;

    /**
     * Batas per jalannya, agar satu detak tidak menahan antrean terlalu lama.
     */
    public const BATCH_SIZE = 50;

    public function handle(PaymentGatewayManager $gateways): void
    {
        $payments = Payment::query()
            ->whereIn('provider', [PaymentProvider::Duitku, PaymentProvider::Qris])
            ->open()
            ->where('created_at', '<=', now()->subMinutes(self::MIN_AGE_MINUTES))
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();

        foreach ($payments as $payment) {
            $this->sync($gateways, $payment);
        }
    }

    private function sync(PaymentGatewayManager $gateways, Payment $payment): void
    {
        try {
            $status = $gateways->for($payment->provider)->checkStatus($payment);
        } catch (GatewayRequestFailed $exception) {
            // Satu tagihan yang bermasalah tidak boleh menghentikan
            // rekonsiliasi tagihan lain pada detak yang sama.
            Log::warning('Rekonsiliasi status pembayaran gagal.', [
                'payment' => $payment->invoice_number,
                'status' => $exception->statusCode,
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        if ($status !== PaymentStatus::Paid) {
            return;
        }

        DB::transaction(function () use ($payment): void {
            $locked = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            // Callback-nya mungkin tiba justru saat permintaan ini berjalan.
            if ($locked->status === PaymentStatus::Paid) {
                return;
            }

            $locked->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
            ]);

            PaymentSucceeded::dispatch($locked);
        });
    }
}
