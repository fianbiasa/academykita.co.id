<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Contracts;

/**
 * Objek terbayar yang dapat menjelaskan apa yang menunggu pembelinya.
 *
 * Kabar lunas dikirim Billing, tetapi Billing tidak tahu apa yang terjadi
 * sesudahnya — pendaftaran menunggu berkas, tiket acara menunggu hari-H,
 * kelas online langsung terbuka. Sebelum kontrak ini, kalimat lanjutannya
 * ditulis keras di dalam listener dengan bunyi khas pendaftaran, sehingga
 * pembeli kelas online disuruh melengkapi berkas persyaratan yang tidak
 * pernah diminta darinya, lalu ditautkan ke halaman pendaftaran yang
 * kosong.
 */
interface PaymentFollowUp
{
    /**
     * Satu kalimat tentang langkah berikutnya, beserta alamat tujuannya.
     *
     * `extra` menampung satu paragraf tambahan yang ditempatkan paling
     * bawah, sesudah alamat tujuannya — misalnya undangan grup WhatsApp
     * angkatan. Opsional dan sering kosong, sebab tidak setiap barang
     * terbeli punya kelanjutan kedua.
     *
     * @return array{instruction: string, url: string, extra?: ?string}
     */
    public function paidFollowUp(): array;
}
