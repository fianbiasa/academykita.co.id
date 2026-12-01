<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Exceptions\WaSendRequestFailed;

/**
 * Pengirim pesan WhatsApp.
 *
 * Disembunyikan di balik kontrak dengan alasan yang sama seperti
 * EmailSender: modul domain tidak boleh tahu nama penyedianya, dan
 * mengganti penyedia tidak boleh menyentuh satu pun modul domain.
 */
interface WhatsAppSender
{
    /**
     * Siap dipakai? Tanpa kunci API dan nama session, tidak ada satu pun
     * pesan yang dapat terkirim.
     */
    public function isConfigured(): bool;

    /**
     * Mengirim satu pesan teks.
     *
     * @param  string  $to  Nomor tujuan dalam bentuk apa pun; penyedianya
     *                      yang membakukan.
     * @return string|null Penanda pesan dari penyedia, bila ada.
     *
     * @throws WaSendRequestFailed
     */
    public function send(string $to, string $text): ?string;

    /**
     * Keadaan sambungan perangkat, untuk tombol uji di panel admin.
     *
     * @return array{connected: bool, status: string}
     */
    public function status(): array;
}
