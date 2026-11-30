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

/**
 * Membatalkan sebuah pendaftaran dan melepaskan kursinya kembali.
 */
class CancelRegistration
{
    public function handle(EventRegistration $registration): EventRegistration
    {
        /*
         * Yang sudah hadir tidak dapat dibatalkan. Kehadirannya adalah
         * fakta yang sudah terjadi, dan membatalkannya akan membuat
         * daftar hadir acara tidak lagi cocok dengan siapa yang benar-
         * benar datang.
         */
        if ($registration->status === EventRegistrationStatus::Attended) {
            return $registration;
        }

        $registration->update(['status' => EventRegistrationStatus::Cancelled]);

        return $registration->refresh();
    }
}
