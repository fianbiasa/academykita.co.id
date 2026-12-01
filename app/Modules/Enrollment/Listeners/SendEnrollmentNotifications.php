<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Listeners;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Enrollment\Events\DocumentReviewed;
use App\Modules\Enrollment\Events\EnrollmentCreated;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\OperationalMail;

/**
 * Memberi tahu peserta setiap kali status pendaftarannya berubah.
 *
 * Tanpa ini, peserta hanya tahu berkasnya ditolak atau pembayarannya sudah
 * diverifikasi bila mereka membuka situs sendiri — celah yang paling terasa
 * pada alur yang sudah berjalan.
 */
class SendEnrollmentNotifications
{
    public function __construct(private readonly OperationalMail $mail) {}

    public function enrollmentCreated(EnrollmentCreated $event): void
    {
        $enrollment = $event->enrollment->loadMissing(['batch.scheme', 'participant']);

        $this->mail->queue(
            to: $enrollment->participant->email,
            subject: "Pendaftaran {$enrollment->registration_number} diterima",
            heading: 'Pendaftaran Anda sudah kami terima',
            view: 'emails.enrollment-created',
            data: [
                'participantName' => $enrollment->participant->name,
                'registrationNumber' => $enrollment->registration_number,
                'schemeName' => $enrollment->batch->scheme->name,
                'schedule' => $this->schedule($enrollment),
                'totalAmount' => $this->rupiah($enrollment->total_amount),
            ],
            actionUrl: route('peserta.enrollments.show', $enrollment),
            actionLabel: 'Lanjutkan Pembayaran',
            idempotencyKey: "enrollment-created-{$enrollment->id}",
            purpose: 'enrollment.created',
            related: $enrollment,
            metadata: ['registration_number' => $enrollment->registration_number],
        );
    }

    public function documentReviewed(DocumentReviewed $event): void
    {
        $document = $event->document->loadMissing('enrollment.participant');
        $enrollment = $document->enrollment;

        $this->mail->queue(
            to: $enrollment->participant->email,
            subject: $event->approved
                ? "Berkas {$document->type->label()} disetujui"
                : "Berkas {$document->type->label()} perlu diperbaiki",
            heading: $event->approved ? 'Berkas Anda disetujui' : 'Berkas Anda perlu diperbaiki',
            view: 'emails.document-reviewed',
            data: [
                'participantName' => $enrollment->participant->name,
                'registrationNumber' => $enrollment->registration_number,
                'documentType' => $document->label ?? $document->type->label(),
                'approved' => $event->approved,
                'reason' => $document->rejection_reason,
            ],
            actionUrl: route('peserta.enrollments.show', $enrollment),
            actionLabel: $event->approved ? 'Lihat Pendaftaran' : 'Unggah Ulang Berkas',
            // Kunci memuat waktu tinjauan: berkas yang sama bisa ditinjau
            // beberapa kali setelah diunggah ulang, dan setiap hasil perlu
            // sampai ke peserta.
            idempotencyKey: "document-reviewed-{$document->id}-{$document->reviewed_at?->timestamp}",
            purpose: 'document.reviewed',
            related: $enrollment,
        );
    }

    public function paymentSucceeded(PaymentSucceeded $event): void
    {
        $payment = $event->payment;

        if ($payment->payable_type !== (new Enrollment)->getMorphClass()) {
            return;
        }

        $payer = $payment->payer;

        if ($payer === null) {
            return;
        }

        /*
         * Diarahkan ke halaman pendaftarannya, bukan ke tagihan yang
         * baru saja lunas. Tagihan yang sudah dibayar tidak menyisakan
         * satu pun tindakan; yang menunggu peserta adalah berkasnya.
         */
        $enrollment = $payment->payable;

        $this->mail->queue(
            to: $payer->email,
            subject: "Pembayaran {$payment->invoice_number} terverifikasi",
            heading: 'Pembayaran Anda sudah terverifikasi',
            view: 'emails.payment-verified',
            data: [
                'participantName' => $payer->name,
                'invoiceNumber' => $payment->invoice_number,
                'totalAmount' => $this->rupiah($payment->total_amount),
                'paidAt' => $payment->paid_at?->translatedFormat('j F Y, H:i') ?? '-',
            ],
            actionUrl: $enrollment instanceof Enrollment
                ? route('peserta.enrollments.show', $enrollment)
                : route('peserta.payments.show', $payment),
            actionLabel: 'Unggah Berkas',
            idempotencyKey: "payment-verified-{$payment->id}",
            purpose: 'payment.verified',
            related: $payment,
            metadata: ['invoice_number' => $payment->invoice_number],
        );
    }

    public function enrollmentVerified(EnrollmentVerified $event): void
    {
        $enrollment = $event->enrollment->loadMissing(['batch.scheme', 'participant']);

        $this->mail->queue(
            to: $enrollment->participant->email,
            subject: "Pendaftaran {$enrollment->registration_number} terverifikasi",
            heading: 'Pendaftaran Anda terverifikasi',
            view: 'emails.enrollment-verified',
            data: [
                'participantName' => $enrollment->participant->name,
                'registrationNumber' => $enrollment->registration_number,
                'schemeName' => $enrollment->batch->scheme->name,
                'schedule' => $this->schedule($enrollment),
                'location' => $enrollment->batch->location_name ?? 'Daring',
            ],
            actionUrl: route('peserta.enrollments.show', $enrollment),
            actionLabel: 'Lihat Detail',
            idempotencyKey: "enrollment-verified-{$enrollment->id}",
            purpose: 'enrollment.verified',
            related: $enrollment,
        );
    }

    private function schedule(Enrollment $enrollment): string
    {
        return $enrollment->batch->start_date->translatedFormat('j F Y')
            .' – '.$enrollment->batch->end_date->translatedFormat('j F Y');
    }

    private function rupiah(string $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
