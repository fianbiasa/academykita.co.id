<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * Mencari gambar profil untuk sebuah alamat email di layanan luar.
 */
interface AvatarResolver
{
    /**
     * Alamat gambar, atau null bila tidak ada.
     *
     * Null adalah jawaban yang sah dan sering: pemanggilnya menampilkan
     * inisial. Implementasi tidak boleh melempar galat karena masalah
     * jaringan — avatar bukan alasan yang cukup untuk menjatuhkan halaman.
     */
    public function urlFor(string $email, int $size = 160): ?string;
}
