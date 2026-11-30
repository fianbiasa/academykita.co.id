<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers\Admin;

use App\Modules\Event\Actions\CancelRegistration;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Event\Services\TicketNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrantController
{
    public function __construct(private readonly TicketNotifier $notifier) {}

    public function index(Request $request, Event $event): Response
    {
        Gate::authorize('viewAny', EventRegistration::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:20'],
            'cari' => ['nullable', 'string', 'max:120'],
        ]);

        $event->loadCount([
            'registrations as seats_taken' => fn ($q) => $q->occupyingSeat(),
            'registrations as attended_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
        ]);

        return inertia('admin/events/registrants', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'startsAtLabel' => $event->starts_at->translatedFormat('l, d F Y · H:i'),
                'statusLabel' => $event->status->label(),
                'quota' => $event->quota,
                'seatsTaken' => $event->seats_taken,
                'seatsLeft' => $event->seatsLeft(),
                'attendedCount' => $event->attended_count,
                'isFree' => $event->isFree(),
            ],
            'registrants' => EventRegistration::query()
                ->where('event_id', $event->getKey())
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['cari'] ?? null, fn ($q, $term) => $q->where(
                    fn ($w) => $w->where('name', 'like', cari_like($term))
                        ->orWhere('email', 'like', cari_like($term))
                        ->orWhere('ticket_code', 'like', cari_like($term)),
                ))
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString()
                ->through(fn (EventRegistration $row): array => [
                    'id' => $row->id,
                    'ticketCode' => $row->ticket_code,
                    'name' => $row->name,
                    'email' => $row->email,
                    'phone' => $row->phone,
                    'companyName' => $row->company_name,
                    'jobTitle' => $row->job_title,
                    'status' => $row->status->value,
                    'statusLabel' => $row->status->label(),
                    'checkedInLabel' => $row->checked_in_at?->translatedFormat('d M Y · H:i'),
                    'hasAccount' => $row->user_id !== null,
                ]),
            'statuses' => array_map(
                fn (EventRegistrationStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                EventRegistrationStatus::cases(),
            ),
            'filters' => $filters,
        ]);
    }

    public function cancel(EventRegistration $registration, CancelRegistration $cancel): RedirectResponse
    {
        Gate::authorize('viewAny', EventRegistration::class);

        if ($registration->status === EventRegistrationStatus::Attended) {
            return back()->withErrors([
                'registration' => 'Pendaftar ini sudah tercatat hadir dan tidak dapat dibatalkan.',
            ]);
        }

        $cancel->handle($registration);

        return back()->with('success', 'Pendaftaran dibatalkan. Kursinya kembali tersedia.');
    }

    /**
     * Mengirim ulang e-tiket.
     *
     * Dibutuhkan karena email bisa tersangkut spam atau alamatnya salah
     * ketik lalu diperbaiki staf.
     */
    public function resendTicket(EventRegistration $registration): RedirectResponse
    {
        Gate::authorize('viewAny', EventRegistration::class);

        $registration->loadMissing('event');

        if (! $registration->hasValidTicket()) {
            return back()->withErrors([
                'registration' => $registration->invalidTicketReason(),
            ]);
        }

        $this->notifier->sendTicket($registration->load('event'));

        return back()->with('success', "E-tiket dikirim ulang ke {$registration->email}.");
    }

    /**
     * Ekspor daftar hadir.
     */
    public function export(Event $event): StreamedResponse
    {
        Gate::authorize('viewAny', EventRegistration::class);

        $rows = EventRegistration::where('event_id', $event->getKey())
            ->occupyingSeat()
            ->orderBy('name')
            ->get();

        $filename = 'peserta-'.$event->slug.'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                throw new RuntimeException('Tidak dapat membuka aliran keluaran untuk ekspor CSV.');
            }

            // BOM agar Excel di Windows membaca karakter non-ASCII dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Kode Tiket', 'Nama', 'Email', 'Telepon', 'Instansi',
                'Jabatan', 'Status', 'Waktu Hadir',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->ticket_code,
                    $row->name,
                    $row->email,
                    $row->phone,
                    $row->company_name,
                    $row->job_title,
                    $row->status->label(),
                    $row->checked_in_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
