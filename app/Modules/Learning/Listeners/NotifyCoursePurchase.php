<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Learning\Models\Course;
use App\Modules\Platform\Contracts\OperationalMail;

/**
 * Mengabari pembeli kelas online lewat email begitu tagihannya lunas.
 *
 * Pendaftaran batch dan tiket acara masing-masing sudah punya kabar
 * sendiri; pembelian kelas online tidak pernah punya. Pembelinya
 * membayar, kelasnya terbuka, dan tidak ada satu pun surat yang
 * menerangkan bahwa uangnya sampai — satu-satunya petunjuk adalah
 * halaman yang kadung ditutup setelah membayar.
 *
 * Terpisah dari GrantCourseAccessOnPurchase dengan sengaja: pembukaan
 * akses harus berjalan seketika di dalam permintaan, sedangkan surat
 * boleh menunggu antrean. Menggabungkannya membuat kegagalan mengirim
 * surat ikut menggagalkan pembukaan akses.
 */
class NotifyCoursePurchase
{
    public function __construct(private readonly OperationalMail $mail) {}

    public function handle(PaymentSucceeded $event): void
    {
        $payment = $event->payment;
        $course = $payment->payable;

        if (! $course instanceof Course) {
            return;
        }

        $payer = $payment->payer;

        if ($payer === null) {
            return;
        }

        $this->mail->queue(
            to: $payer->email,
            subject: "Pembayaran {$payment->invoice_number} terverifikasi",
            heading: 'Kelas Anda sudah terbuka',
            view: 'emails.payment-verified',
            data: [
                'participantName' => $payer->name,
                'invoiceNumber' => $payment->invoice_number,
                'totalAmount' => 'Rp '.number_format((float) $payment->total_amount, 0, ',', '.'),
                'paidAt' => $payment->paid_at?->translatedFormat('j F Y, H:i') ?? '-',
            ],
            actionUrl: route('courses.show', $course),
            actionLabel: 'Buka Kelas',
            /*
             * Terikat pada tagihannya, bukan pada waktu. Webhook Duitku
             * dapat tiba dua kali untuk tagihan yang sama, dan pembeli
             * tidak boleh menerima dua surat yang bunyinya sama persis.
             */
            idempotencyKey: "course-purchased-{$payment->id}",
            purpose: 'course.purchased',
            related: $course,
        );
    }
}
