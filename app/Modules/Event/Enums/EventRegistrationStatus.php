<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Enums;

enum EventRegistrationStatus: string
{
    case Registered = 'registered';
    case Confirmed = 'confirmed';
    case Attended = 'attended';
    case Cancelled = 'cancelled';

    /**
     * Label yang terbaca pengunjung, diambil dari kamus dwibahasa.
     *
     * Kunci daunnya adalah nilai enum ini sendiri, sehingga sebuah case
     * baru hanya perlu ditambahkan di satu tempat — bukan di sini dan di
     * berkas lang, di mana yang kedua mudah tertinggal.
     */
    public function label(): string
    {
        return __('ui.enums.event_registration_status.'.$this->value);
    }

    /**
     * Masih menempati kuota.
     *
     * Pendaftaran yang dibatalkan melepas kursinya kembali; yang sudah
     * hadir jelas tetap memakainya.
     */
    public function occupiesSeat(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * Berhak atas e-tiket.
     */
    public function hasTicket(): bool
    {
        return $this !== self::Cancelled;
    }
}
