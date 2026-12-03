<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Enums;

/**
 * Tempat sebuah tautan menu muncul di situs publik.
 *
 * Tiga tempat, bukan satu daftar bebas. Tata letaknya sudah ditentukan
 * desain — satu baris menu di kepala halaman dan dua kolom di kaki —
 * sehingga tempat yang dapat dipilih staf memang terbatas pada ketiganya.
 */
enum MenuLocation: string
{
    case Primary = 'primary';
    case FooterQuick = 'footer_quick';
    case FooterInfo = 'footer_info';

    public function label(): string
    {
        return match ($this) {
            self::Primary => 'Menu Utama',
            self::FooterQuick => 'Footer — Tautan Cepat',
            self::FooterInfo => 'Footer — Informasi',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Primary => 'Baris menu di kepala halaman. Tampil mulai lebar layar besar. Tautannya boleh menampung submenu.',
            self::FooterQuick => 'Kolom pertama di kaki halaman. Daftar rata, tanpa submenu.',
            self::FooterInfo => 'Kolom kedua di kaki halaman. Daftar rata, tanpa submenu.',
        };
    }

    /**
     * Apakah tautan di tempat ini boleh menampung submenu.
     *
     * Hanya menu kepala halaman. Kaki halaman digambar sebagai dua
     * kolom daftar rata — tidak ada desain untuk tingkat kedua di sana,
     * dan mengizinkannya berarti menerbitkan susunan yang tidak pernah
     * dirancang untuk digambar. Satu tempat saja yang menyimpan aturan
     * ini, supaya layar admin dan validasi tidak pernah berbeda
     * pendapat.
     */
    public function supportsNesting(): bool
    {
        return $this === self::Primary;
    }
}
