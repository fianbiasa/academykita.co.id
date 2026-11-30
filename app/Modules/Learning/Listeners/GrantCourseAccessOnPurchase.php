<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Learning\Actions\GrantCourseAccess;
use App\Modules\Learning\Models\Course;
use Illuminate\Support\Facades\Log;

/**
 * Membuka kelas yang dibeli langsung setelah tagihannya lunas.
 *
 * Berjalan di dalam permintaan, bukan lewat antrean. Pembeli yang baru
 * saja membayar akan segera membuka kelasnya; menunda beberapa detik
 * lewat antrean hanya menghasilkan layar "Anda belum punya akses" tepat
 * setelah uangnya terkirim.
 *
 * Aman diulang: GrantCourseAccess tidak menyentuh akses yang sudah ada,
 * dan webhook Duitku dapat tiba dua kali untuk tagihan yang sama.
 */
class GrantCourseAccessOnPurchase
{
    public function __construct(private readonly GrantCourseAccess $grant) {}

    public function handle(PaymentSucceeded $event): void
    {
        $payable = $event->payment->payable;

        if (! $payable instanceof Course) {
            return;
        }

        $userId = $event->payment->user_id;

        if ($userId === null) {
            return;
        }

        $granted = $this->grant->grant(
            course: $payable,
            userId: (int) $userId,
            paymentId: (int) $event->payment->getKey(),
        );

        if ($granted) {
            Log::warning('Akses kelas online dibuka dari pembelian.', [
                'kelas' => $payable->slug,
                'peserta' => $userId,
                'pembayaran' => $event->payment->invoice_number,
            ]);
        }
    }
}
