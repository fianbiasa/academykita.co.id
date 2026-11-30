<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Enums;

enum DeliveryMode: string
{
    case Offline = 'offline';
    case Online = 'online';
    case Hybrid = 'hybrid';

    /**
     * Label yang terbaca pengunjung, diambil dari kamus dwibahasa.
     *
     * Kunci daunnya adalah nilai enum ini sendiri, sehingga sebuah case
     * baru hanya perlu ditambahkan di satu tempat — bukan di sini dan di
     * berkas lang, di mana yang kedua mudah tertinggal.
     */
    public function label(): string
    {
        return __('ui.enums.delivery_mode.'.$this->value);
    }
}
