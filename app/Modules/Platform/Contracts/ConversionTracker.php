<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * Pelaporan konversi ke penyedia luar.
 *
 * Konversi adalah pendapatan yang diakui penyedia sebagai hasil dari
 * kampanye pemasarannya. Pelaporan ini satu arah dan tidak memengaruhi
 * status apa pun di sistem kita.
 */
interface ConversionTracker
{
    /**
     * Melaporkan satu konversi.
     *
     * Penanda asalnya boleh berupa email pembeli atau ID pesan yang
     * diklik; salah satu wajib ada. Kembaliannya adalah jawaban mentah
     * penyedia, atau null bila permintaan tidak jadi dikirim.
     *
     * @param  int  $amount  Nilai dalam rupiah penuh, tanpa desimal.
     * @param  string|null  $orderId  Penanda pesanan; pengulangan tidak dihitung dua kali.
     * @return array<string, mixed>|null
     */
    public function record(
        int $amount,
        ?string $email = null,
        ?string $orderId = null,
        ?string $messageId = null,
    ): ?array;

    public function isConfigured(): bool;
}
