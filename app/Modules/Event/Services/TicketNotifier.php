<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Services;

use App\Modules\Event\Models\EventRegistration;
use App\Modules\Platform\Contracts\OperationalMail;

/**
 * Mengirim e-tiket dan pengumuman kepada pendaftar.
 */
class TicketNotifier
{
    public function __construct(private readonly OperationalMail $mail) {}

    /**
     * E-tiket. Tautannya memakai kode tiket, bukan id pendaftaran:
     * sebagian pendaftar adalah tamu tanpa akun, dan satu-satunya cara
     * mereka membuka tiketnya adalah tautan ini.
     */
    public function sendTicket(EventRegistration $registration): void
    {
        $event = $registration->event;

        $this->mail->queue(
            to: $registration->email,
            subject: "E-tiket {$event->title}",
            heading: 'E-tiket Anda sudah siap',
            view: 'emails.event-ticket',
            data: [
                'name' => $registration->name,
                'eventTitle' => $event->title,
                'eventType' => $event->type->label(),
                'schedule' => $event->starts_at->translatedFormat('l, d F Y · H:i').' WIB',
                'location' => $event->delivery_mode->value === 'online'
                    ? 'Daring'
                    : ($event->location_name ?? 'Akan diinformasikan'),
                'ticketCode' => $registration->ticket_code,
            ],
            actionUrl: route('events.ticket', ['ticket' => $registration->ticket_code]),
            actionLabel: 'Buka E-tiket',
            /*
             * Kode tiket, bukan id pendaftarannya. Pendaftaran yang
             * pernah dibatalkan lalu didaftarkan ulang memakai baris yang
             * sama dengan kode tiket baru — memakai id akan membuat
             * tiket keduanya dianggap kiriman ulang dan tidak terkirim.
             */
            idempotencyKey: "event-ticket-{$registration->ticket_code}",
            purpose: 'event.ticket',
            related: $registration,
            metadata: ['ticket_code' => $registration->ticket_code],
        );
    }

    /**
     * Pengumuman dari penyelenggara kepada satu pendaftar.
     */
    public function sendAnnouncement(EventRegistration $registration, string $subject, string $body): void
    {
        $event = $registration->event;

        $this->mail->queue(
            to: $registration->email,
            subject: $subject,
            heading: $subject,
            view: 'emails.event-announcement',
            data: [
                'name' => $registration->name,
                'eventTitle' => $event->title,
                'body' => $body,
            ],
            actionUrl: route('events.ticket', ['ticket' => $registration->ticket_code]),
            actionLabel: 'Buka E-tiket',
            /*
             * Isi pengumuman ikut menentukan kuncinya. Penyelenggara
             * boleh mengirim beberapa pengumuman berbeda ke acara yang
             * sama; yang dicegah adalah tombol kirim yang tertekan dua
             * kali untuk pengumuman yang sama persis.
             */
            idempotencyKey: 'event-announcement-'.$registration->getKey().'-'.substr(hash('sha256', $subject.$body), 0, 16),
            purpose: 'event.announcement',
            related: $registration,
            metadata: ['ticket_code' => $registration->ticket_code],
        );
    }
}
