<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Actions;

use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Shared\Models\User;

/**
 * Mencatat kehadiran di meja registrasi.
 */
class CheckInRegistration
{
    /**
     * @return array{registration: EventRegistration, alreadyCheckedIn: bool}
     */
    public function handle(EventRegistration $registration, User $officer): array
    {
        /*
         * Pemindaian kedua TIDAK menimpa waktu kedatangan yang pertama.
         * Antrean di meja registrasi membuat satu tiket kerap dipindai
         * dua kali, dan jam masuk yang bergeser menghapus satu-satunya
         * catatan kapan orang itu benar-benar datang.
         *
         * Dikembalikan sebagai informasi, bukan galat: petugas perlu
         * tahu tiket ini sudah pernah masuk — itu justru tanda tiket
         * yang beredar ganda.
         */
        if ($registration->hasCheckedIn()) {
            return ['registration' => $registration, 'alreadyCheckedIn' => true];
        }

        $registration->update([
            'status' => EventRegistrationStatus::Attended,
            'checked_in_at' => now(),
            'checked_in_by' => $officer->getKey(),
        ]);

        return ['registration' => $registration->refresh(), 'alreadyCheckedIn' => false];
    }
}
