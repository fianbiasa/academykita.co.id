<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers\Public;

use App\Modules\Event\Models\EventRegistration;
use App\Modules\Platform\Support\PageMeta;
use App\Modules\Shared\Services\QrCodeRenderer;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * E-tiket, dibuka lewat kode tiketnya.
 *
 * Sengaja tanpa login: sebagian pendaftar adalah tamu tanpa akun, dan
 * memaksa mereka membuat akun hanya untuk melihat tiket sendiri akan
 * membuat tiketnya tidak pernah dibuka. Yang menjaga adalah kode tiket
 * itu sendiri — 16 karakter acak, bukan nomor berurutan — ditambah batas
 * laju pada route-nya.
 */
class TicketController
{
    public function show(string $ticket): Response
    {
        $registration = EventRegistration::query()
            ->where('ticket_code', $ticket)
            ->with('event')
            ->firstOrFail();

        $event = $registration->event;

        return inertia('public/events/ticket', [
            'seo' => PageMeta::make(
                title: __('ui.seo.ticket.title', ['event' => $event->title]),
                description: __('ui.seo.ticket.description', ['event' => $event->title]),
                // Tiket bukan untuk mesin pencari.
                robots: 'noindex, nofollow',
            ),
            'ticket' => [
                'code' => $registration->ticket_code,
                'name' => $registration->name,
                'statusLabel' => $registration->status->label(),
                'isValid' => $registration->hasValidTicket(),
                'invalidReason' => $registration->invalidTicketReason(),
                'checkedInLabel' => $registration->checked_in_at?->translatedFormat('d F Y · H:i'),
                'qrUrl' => route('events.ticket.qr', ['ticket' => $registration->ticket_code]),
            ],
            'event' => [
                'title' => $event->title,
                'slug' => $event->slug,
                'typeLabel' => $event->type->label(),
                'deliveryLabel' => $event->delivery_mode->label(),
                'startsAtLabel' => $event->starts_at->translatedFormat('l, d F Y · H:i'),
                'endsTimeLabel' => $event->ends_at->format('H:i'),
                'locationName' => $event->location_name,
                'address' => $event->address,
                'mapsUrl' => $event->maps_url,
                /*
                 * Tautan ruang daring hanya muncul di sini, bukan di
                 * halaman acara yang terbuka untuk umum.
                 */
                'onlineUrl' => $registration->hasValidTicket() ? $event->online_url : null,
                'statusLabel' => $event->status->label(),
            ],
        ]);
    }

    /**
     * Kode QR tiket sebagai SVG.
     *
     * Isinya URL check-in, bukan kode tiket telanjang: petugas cukup
     * memindainya dengan kamera ponsel dan langsung sampai di halaman
     * presensi — tanpa aplikasi pemindai khusus.
     */
    public function qr(string $ticket, QrCodeRenderer $renderer): HttpResponse
    {
        $registration = EventRegistration::query()
            ->where('ticket_code', $ticket)
            ->firstOrFail();

        $url = route('events.checkin', ['ticket' => $registration->ticket_code]);

        return response($renderer->svg($url), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
