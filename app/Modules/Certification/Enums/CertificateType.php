<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum CertificateType: string
{
    case Pelatihan = 'pelatihan';
    case Kompetensi = 'kompetensi';

    /**
     * Label yang terbaca pengunjung, diambil dari kamus dwibahasa.
     *
     * Kunci daunnya adalah nilai enum ini sendiri, sehingga sebuah case
     * baru hanya perlu ditambahkan di satu tempat — bukan di sini dan di
     * berkas lang, di mana yang kedua mudah tertinggal.
     */
    public function label(): string
    {
        return __('ui.enums.certificate_type.'.$this->value);
    }

    /**
     * Sertifikat kompetensi menuntut hasil asesmen "kompeten"; sertifikat
     * pelatihan cukup kehadiran dan penyelesaian materi.
     */
    public function requiresAssessment(): bool
    {
        return $this === self::Kompetensi;
    }
}
