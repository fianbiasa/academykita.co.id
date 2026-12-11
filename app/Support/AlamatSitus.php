<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Alamat kanonis situs, dibaca dari APP_URL.
 *
 * Ada dua hal berbeda di dalam satu APP_URL, dan menyamakan keduanya
 * adalah sumber kerusakan yang sunyi.
 *
 * `host()` adalah nama host yang MENYAJIKAN situs — yang harus dipakai
 * setiap alamat absolut yang kita buat. Sejak Cloudflare mengalihkan
 * apex ke `www.` pada 4 Desember 2026, alamat yang masih memakai apex
 * dijawab 301 sebelum menyentuh origin. Peramban mengikutinya tanpa
 * mengeluh; pengirim webhook tidak. Delapan webhook kirim.id gagal
 * terkirim antara 4–11 Desember 2026 karena URL yang terdaftar di sana
 * memakai apex.
 *
 * `domain()` adalah domain terdaftarnya — apex, tanpa `www.`. Ia bukan
 * alamat, melainkan identitas, dan karena itu TIDAK boleh ikut berubah
 * saat host penyajinya berubah:
 *
 *   - Relying Party ID passkey terikat pada nilai ini. Menggantinya
 *     dengan `www.academykita.co.id` membuat seluruh passkey yang sudah
 *     terdaftar ditolak peramban — tidak dapat dipulihkan selain
 *     mendaftar ulang satu per satu. Apex tetap sah sebagai RP ID untuk
 *     ceremony yang berjalan di `www.` karena ia akhiran yang terdaftar
 *     dari host itu.
 *   - Sertifikat PDF mencetaknya sebagai alamat verifikasi. Lembar yang
 *     sudah dicetak menyebut apex, dan lembar berikutnya tidak boleh
 *     menyebut yang lain.
 */
final class AlamatSitus
{
    /**
     * Asal kanonis, lengkap dengan skema dan tanpa garis miring penutup:
     * `https://www.academykita.co.id`.
     */
    public static function asal(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    /**
     * Host yang menyajikan situs: `www.academykita.co.id`.
     */
    public static function host(): string
    {
        return Str::lower((string) parse_url(self::asal(), PHP_URL_HOST));
    }

    /**
     * Domain terdaftar, tanpa `www.`: `academykita.co.id`.
     */
    public static function domain(): string
    {
        return Str::replaceFirst('www.', '', self::host());
    }

    /**
     * Asal yang sah bagi ceremony passkey: domain terdaftarnya dan
     * `www.`-nya sekaligus.
     *
     * Keduanya milik kita, dan keduanya dapat menjadi tempat peramban
     * menjalankan ceremony. Mendaftarkan hanya salah satunya membuat
     * passkey mati tanpa gejala pada hari pengalihan apex ke `www.`
     * diubah — di satu sisi maupun sebaliknya.
     *
     * @return list<string>
     */
    public static function asalDiizinkan(): array
    {
        $skema = Str::before(self::asal(), '://');
        $domain = self::domain();

        return array_values(array_unique([
            "{$skema}://{$domain}",
            "{$skema}://www.{$domain}",
        ]));
    }
}
