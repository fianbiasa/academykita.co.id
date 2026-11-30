<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers\Public;

use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Event\Actions\RegisterForEvent;
use App\Modules\Event\Exceptions\EventRegistrationRejected;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Event\Services\TicketNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController
{
    public function __construct(
        private readonly RegisterForEvent $register,
        private readonly TicketNotifier $notifier,
        private readonly PaymentCreator $payments,
    ) {}

    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->status->isPublic(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'phone' => ['nullable', 'string', 'max:25'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:120'],
        ], [], [
            'name' => 'nama',
            'email' => 'email',
            'phone' => 'nomor telepon',
            'company_name' => 'nama instansi',
            'job_title' => 'jabatan',
        ]);

        try {
            $registration = $this->register->handle($event, $validated, $request->user());
        } catch (EventRegistrationRejected $exception) {
            return back()->withErrors(['email' => $exception->getMessage()])->withInput();
        }

        if ($event->isFree()) {
            $this->notifier->sendTicket($registration);

            return to_route('events.ticket', ['ticket' => $registration->ticket_code])
                ->with('success', 'Pendaftaran berhasil. E-tiket sudah dikirim ke email Anda.');
        }

        return $this->bill($registration, $request);
    }

    /**
     * Event berbayar: tagihan diterbitkan lewat kontrak Billing, dan
     * e-tiket menyusul setelah pembayarannya lunas — ConfirmRegistration-
     * OnPayment yang mendengarkannya.
     */
    private function bill(EventRegistration $registration, Request $request): RedirectResponse
    {
        $payer = $request->user();

        if ($payer === null) {
            /*
             * Tagihan menuntut akun: pembayaran perlu ditelusuri,
             * diverifikasi, dan dibuka kembali oleh pemiliknya. Kursinya
             * sudah ditahan atas nama email yang didaftarkan, jadi yang
             * tersisa hanya masuk atau mendaftar akun.
             */
            return to_route('login')->with(
                'success',
                'Kursi Anda sudah ditahan. Masuk atau buat akun untuk melanjutkan pembayaran tiket.',
            );
        }

        $result = $this->payments->handle(
            payable: $registration,
            payer: $payer,
            amount: (float) $registration->event->price,
        );

        $registration->update(['payment_id' => $result['payment']->getKey()]);

        return to_route('peserta.payments.show', $result['payment'])
            ->with('success', 'Kursi Anda sudah ditahan. Selesaikan pembayaran untuk menerima e-tiket.');
    }
}
