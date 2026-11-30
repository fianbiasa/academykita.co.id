<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Jobs;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\EventRegistration;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Melepaskan kursi yang tagihannya tidak pernah dibayar.
 *
 * ExpireStalePayments hanya menutup tagihannya; kursinya sendiri tetap
 * tercatat sebagai terpakai. Tanpa pelepasan ini, lima puluh orang yang
 * menekan "Daftar & Bayar" lalu tidak membayar membuat acaranya tampil
 * penuh selamanya — dan pendaftar sungguhan ditolak. Itu juga jalan
 * termurah melumpuhkan kuota sebuah acara dari luar.
 *
 * Yang sudah hadir tidak pernah ikut dilepas: kehadirannya fakta yang
 * sudah terjadi, apa pun keadaan tagihannya.
 */
class ReleaseUnpaidRegistrations implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<PaymentStatus>
     */
    private const DEAD = [
        PaymentStatus::Expired,
        PaymentStatus::Failed,
        PaymentStatus::Cancelled,
    ];

    public function handle(): int
    {
        $deadPaymentIds = Payment::query()
            ->whereIn('status', array_map(
                fn (PaymentStatus $status): string => $status->value,
                self::DEAD,
            ))
            ->pluck('id');

        if ($deadPaymentIds->isEmpty()) {
            return 0;
        }

        $released = EventRegistration::query()
            ->where('status', EventRegistrationStatus::Registered)
            ->whereIn('payment_id', $deadPaymentIds)
            ->update([
                'status' => EventRegistrationStatus::Cancelled,
                'updated_at' => now(),
            ]);

        if ($released > 0) {
            Log::info('Kursi acara dilepas karena tagihannya tidak dibayar.', [
                'jumlah' => $released,
            ]);
        }

        return $released;
    }
}
