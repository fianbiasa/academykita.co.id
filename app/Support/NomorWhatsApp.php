<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Support;

/**
 * Pembakuan nomor WhatsApp Indonesia.
 *
 * Peserta mengetik nomornya dengan segala cara: `0812…`, `62812…`,
 * `+62 812-3456-7890`, kadang dengan spasi, titik, atau tanda hubung.
 * WaSend memang menerima ketiga bentuknya, tetapi KITA tidak boleh
 * menyimpan tiga bentuk berbeda untuk satu orang yang sama — pencarian
 * staf meleset, dan satu peserta dapat terdaftar dua kali.
 *
 * Bentuk bakunya `628…`: tanpa tanda tambah, tanpa pemisah.
 *
 * Tinggal di App\Support, bukan di dalam modul: ia tidak punya
 * ketergantungan apa pun dan dipakai modul Shared maupun Platform.
 * Menaruhnya di Platform\Services memaksa Shared memanggil service
 * modul lain secara langsung — persis yang dilarang batas antarmodul.
 */
final class NomorWhatsApp
{
    /**
     * Mengembalikan null bila yang tersisa tidak masuk akal sebagai
     * nomor seluler Indonesia. Null lebih jujur daripada menyimpan
     * sesuatu yang pasti gagal saat dikirimi pesan.
     */
    public static function baku(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $angka = preg_replace('/\D+/', '', $nomor) ?? '';

        if ($angka === '') {
            return null;
        }

        // 0812… -> 62812…
        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        }

        /*
         * 812… tanpa awalan apa pun. Nomor seluler Indonesia selalu
         * dimulai dengan 8 setelah kode negaranya, sehingga tebakan ini
         * aman — dan jauh lebih sering benar daripada menolaknya.
         */
        if (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        /*
         * Harus 62 diikuti 8: itu penanda nomor SELULER Indonesia, dan
         * WhatsApp hanya ada di nomor seluler. Tanpa pemeriksaan ini
         * telepon rumah `021-5551234` lolos menjadi `62215551234` —
         * panjangnya masuk akal, bentuknya meyakinkan, dan pesannya
         * tidak akan pernah sampai ke siapa pun.
         */
        if (! str_starts_with($angka, '628')) {
            return null;
        }

        // 62 + 9..13 digit. Lebih pendek atau lebih panjang dari itu
        // bukan nomor seluler Indonesia.
        $panjang = strlen($angka);

        return $panjang >= 11 && $panjang <= 15 ? $angka : null;
    }

    /**
     * Bentuk yang enak dibaca manusia di layar staf: +62 812-3456-7890.
     */
    public static function tampil(?string $nomor): ?string
    {
        $baku = self::baku($nomor);

        if ($baku === null) {
            return null;
        }

        $sisa = substr($baku, 2);
        $potong = [substr($sisa, 0, 3), substr($sisa, 3, 4), substr($sisa, 7)];

        return '+62 '.implode('-', array_filter($potong, fn (string $p): bool => $p !== ''));
    }

    /**
     * Cukup untuk dikenali pemiliknya, tidak cukup untuk dicatat orang lain.
     *
     * Dipakai di layar yang menunggu kode WhatsApp: peserta perlu yakin
     * kodenya dikirim ke nomor yang benar, tanpa nomor itu terpampang
     * utuh di layar yang mungkin sedang dilihat orang di sebelahnya.
     */
    public static function samar(?string $nomor): ?string
    {
        $baku = self::baku($nomor);

        if ($baku === null) {
            return null;
        }

        $sisa = substr($baku, 2);
        $ekor = substr($sisa, -3);
        $kepala = substr($sisa, 0, 3);

        return '+62 '.$kepala.'-****-'.$ekor;
    }
}
