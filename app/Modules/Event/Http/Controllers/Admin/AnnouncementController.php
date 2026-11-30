<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers\Admin;

use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Event\Services\TicketNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Pengumuman massal kepada pendaftar sebuah acara.
 */
class AnnouncementController
{
    public function __construct(private readonly TicketNotifier $notifier) {}

    public function store(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'body' => ['required', 'string', 'min:20', 'max:5000'],
        ], [], ['subject' => 'judul pengumuman', 'body' => 'isi pengumuman']);

        /*
         * Yang dibatalkan tidak ikut dikirimi. Mereka sudah melepas
         * kursinya, dan pengumuman "sampai jumpa besok" kepada orang yang
         * membatalkan hanya membingungkan.
         */
        $recipients = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->occupyingSeat()
            ->with('event')
            ->get();

        foreach ($recipients as $registration) {
            $this->notifier->sendAnnouncement(
                $registration,
                $validated['subject'],
                $validated['body'],
            );
        }

        $count = $recipients->count();

        return back()->with('success', $count === 0
            ? 'Belum ada pendaftar aktif pada acara ini.'
            : "Pengumuman diantrekan untuk {$count} pendaftar.");
    }
}
