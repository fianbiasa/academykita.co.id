<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Listeners;

use App\Modules\Corporate\Events\InquiryReceived;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Contracts\SettingStore;

/**
 * Memberi tahu tim KITA setiap ada permintaan in-house training.
 *
 * Dikirim ke alamat resmi lembaga, bukan ke tiap staf: daftar penerima
 * dikelola di sisi email, bukan di aplikasi.
 */
class NotifyStaffOfInquiry
{
    public function __construct(
        private readonly OperationalMail $mail,
        private readonly SettingStore $settings,
    ) {}

    public function handle(InquiryReceived $event): void
    {
        $recipient = $this->settings->get('contact.email');

        if (! is_string($recipient) || $recipient === '') {
            return;
        }

        $inquiry = $event->inquiry->loadMissing('scheme');

        $this->mail->queue(
            to: $recipient,
            subject: "Permintaan korporat baru: {$inquiry->company_name}",
            heading: 'Permintaan in-house training baru',
            view: 'emails.staff-inquiry',
            data: [
                'details' => [
                    'Perusahaan' => $inquiry->company_name,
                    'Penanggung jawab' => $inquiry->contact_name,
                    'Jabatan' => $inquiry->contact_position,
                    'Email' => $inquiry->contact_email,
                    'Telepon' => $inquiry->contact_phone,
                    'Skema diminati' => $inquiry->scheme?->name,
                    'Jumlah peserta' => $inquiry->participant_count,
                    'Tanggal diinginkan' => $inquiry->preferred_start_date?->translatedFormat('j F Y'),
                    'Lokasi' => $inquiry->preferred_location,
                ],
            ],
            actionUrl: route('admin.inquiries.index'),
            actionLabel: 'Buka Pipeline Korporat',
            idempotencyKey: "corporate-inquiry-{$inquiry->id}",
            purpose: 'corporate.inquiry',
            related: $inquiry,
        );
    }
}
