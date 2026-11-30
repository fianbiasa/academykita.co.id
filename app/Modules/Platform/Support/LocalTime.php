<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Menampilkan waktu kepada pengguna Indonesia.
 *
 * Aplikasi berjalan pada UTC (config/app.php), sedangkan seluruh
 * penggunanya berada di WIB. Ada DUA jenis waktu di basis data dan
 * keduanya tidak boleh diperlakukan sama:
 *
 * 1. **Jam dinding** — diketik manusia lewat kolom `datetime-local`, yang
 *    tidak membawa zona waktu sama sekali. "09:00" berarti pukul sembilan
 *    pagi di Yogyakarta, dan tersimpan apa adanya sebagai "09:00". Nilai
 *    ini TIDAK boleh dikonversi: angka yang diketik adalah angka yang
 *    harus tampil. Gunakan wallClock() dan wallLabel().
 *
 * 2. **Cap waktu mesin** — lahir dari now(), jadi benar-benar UTC.
 *    `checked_in_at`, `created_at`, `paid_at`. Nilai ini WAJIB
 *    dikonversi sebelum ditampilkan, kalau tidak jam 10:01 WIB tercetak
 *    sebagai 03:01. Gunakan label().
 *
 * Membedakan keduanya mudah terlewat, dan akibatnya sama-sama diam:
 * angka yang salah tujuh jam, tanpa galat apa pun.
 */
class LocalTime
{
    public const ZONE = 'Asia/Jakarta';

    /**
     * Cap waktu mesin, dikonversi ke WIB lalu diformat.
     */
    public static function label(
        ?DateTimeInterface $value,
        string $format = 'd F Y · H:i',
    ): ?string {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::instance($value)
            ->setTimezone(self::ZONE)
            ->translatedFormat($format);
    }

    /**
     * Jam dinding, diformat apa adanya tanpa konversi.
     */
    public static function wallLabel(
        ?DateTimeInterface $value,
        string $format = 'l, d F Y · H:i',
    ): ?string {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::instance($value)->translatedFormat($format);
    }

    /**
     * Jam dinding, ditandai zona waktu yang sebenarnya.
     *
     * Dipakai untuk nilai yang wajib berupa ISO 8601 dengan offset benar —
     * schema.org/Event, misalnya, yang dibaca Google untuk menampilkan
     * jadwal acara di hasil pencarian.
     */
    public static function wallClock(DateTimeInterface $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $value->format('Y-m-d H:i:s'),
            self::ZONE,
        );
    }
}
