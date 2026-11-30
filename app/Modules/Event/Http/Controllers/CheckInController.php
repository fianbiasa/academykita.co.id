<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers;

use App\Modules\Event\Actions\CheckInRegistration;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Presensi di meja registrasi.
 *
 * Satu halaman untuk dua langkah: membuka hasil pindaian QR, lalu
 * menekan tombol konfirmasi. Tidak dicatat langsung saat halaman dibuka —
 * GET tidak boleh mengubah data, dan pemindai QR bawaan ponsel kerap
 * memuat pratinjau tautan lebih dulu, yang akan mencatat kehadiran orang
 * yang belum sampai di meja.
 */
class CheckInController
{
    public function __construct(private readonly CheckInRegistration $checkIn) {}

    public function show(string $ticket): Response
    {
        Gate::authorize('checkIn', Event::class);

        $registration = EventRegistration::query()
            ->where('ticket_code', $ticket)
            ->with('event', 'checkedInBy:id,name')
            ->firstOrFail();

        return inertia('events/checkin', [
            'registration' => $this->payload($registration),
            'event' => [
                'title' => $registration->event->title,
                'startsAtLabel' => $registration->event->starts_at->translatedFormat('l, d F Y · H:i'),
                'locationName' => $registration->event->location_name,
            ],
        ]);
    }

    public function store(Request $request, string $ticket): Response
    {
        Gate::authorize('checkIn', Event::class);

        $registration = EventRegistration::query()
            ->where('ticket_code', $ticket)
            ->with('event')
            ->firstOrFail();

        if (! $registration->hasValidTicket()) {
            return inertia('events/checkin', [
                'registration' => $this->payload($registration),
                'event' => [
                    'title' => $registration->event->title,
                    'startsAtLabel' => $registration->event->starts_at->translatedFormat('l, d F Y · H:i'),
                    'locationName' => $registration->event->location_name,
                ],
                'error' => $registration->invalidTicketReason(),
            ]);
        }

        $result = $this->checkIn->handle($registration, $request->user());

        return inertia('events/checkin', [
            'registration' => $this->payload($result['registration']->load('checkedInBy:id,name')),
            'event' => [
                'title' => $registration->event->title,
                'startsAtLabel' => $registration->event->starts_at->translatedFormat('l, d F Y · H:i'),
                'locationName' => $registration->event->location_name,
            ],
            'justCheckedIn' => ! $result['alreadyCheckedIn'],
            'warning' => $result['alreadyCheckedIn']
                ? 'Tiket ini sudah dipindai sebelumnya. Waktu kedatangan yang pertama dipertahankan.'
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EventRegistration $registration): array
    {
        return [
            'ticketCode' => $registration->ticket_code,
            'name' => $registration->name,
            'email' => $registration->email,
            'companyName' => $registration->company_name,
            'jobTitle' => $registration->job_title,
            'status' => $registration->status->value,
            'statusLabel' => $registration->status->label(),
            'isValid' => $registration->hasValidTicket(),
            'invalidReason' => $registration->invalidTicketReason(),
            'checkedInLabel' => $registration->checked_in_at?->translatedFormat('d F Y · H:i'),
            'checkedIn' => $registration->hasCheckedIn(),
            'checkedInByName' => $registration->checkedInBy?->name,
        ];
    }
}
