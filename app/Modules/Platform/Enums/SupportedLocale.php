<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Enums;

/**
 * Bahasa antarmuka yang didukung situs.
 *
 * Namanya BUKAN `Locale`: PHP sudah punya kelas global `Locale` dari
 * ekstensi intl, dan berkas yang mengimpor enum ini akan menutupinya tanpa
 * satu pun peringatan.
 */
enum SupportedLocale: string
{
    case Indonesian = 'id';
    case English = 'en';

    /**
     * Bahasa yang dipakai bila permintaan tidak menyebut apa pun.
     *
     * Bahasa Indonesia, bukan Inggris: hampir seluruh pengunjung KITA
     * berbahasa Indonesia, dan sebagian besar isi situs hanya tersedia
     * dalam bahasa itu.
     */
    public static function default(): self
    {
        return self::Indonesian;
    }

    /**
     * Nama bahasa dalam bahasanya sendiri.
     *
     * Pengalih bahasa dibaca justru oleh orang yang belum mengerti bahasa
     * yang sedang aktif, sehingga "English" harus tetap tertulis "English"
     * saat situs sedang berbahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Indonesian => 'Bahasa Indonesia',
            self::English => 'English',
        };
    }

    /**
     * Label pendek untuk tombol di bilah header.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Indonesian => 'ID',
            self::English => 'EN',
        };
    }

    /**
     * Tag BCP 47 untuk atribut `lang`, `hreflang`, dan Intl di peramban.
     */
    public function bcp47(): string
    {
        return match ($this) {
            self::Indonesian => 'id-ID',
            self::English => 'en-US',
        };
    }
}
