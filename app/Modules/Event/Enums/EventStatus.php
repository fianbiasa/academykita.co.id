<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Completed = 'completed';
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
        return __('ui.enums.event_status.'.$this->value);
    }

    /**
     * Tampil di halaman publik.
     *
     * Event yang sudah selesai tetap tampil — di arsip — karena menjadi
     * bukti rekam jejak KITA. Yang dibatalkan ikut tampil agar orang
     * yang memegang tautannya tahu alasannya, bukan menghadapi 404.
     */
    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }

    /**
     * Tiketnya masih berlaku untuk masuk.
     *
     * Acara yang dibatalkan melumpuhkan seluruh tiketnya sekaligus. Acara
     * yang pendaftarannya ditutup atau sudah selesai TIDAK: orang yang
     * sudah memegang tiket tetap berhak masuk, dan daftar hadir acara yang
     * sudah selesai masih dibaca untuk laporan.
     */
    public function acceptsTicket(): bool
    {
        return $this !== self::Cancelled && $this !== self::Draft;
    }

    /**
     * Masih menerima pendaftar baru.
     */
    public function acceptsRegistration(): bool
    {
        return $this === self::Published;
    }
}
