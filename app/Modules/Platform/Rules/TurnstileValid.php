<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Rules;

use App\Modules\Platform\Services\Turnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Aturan validasi untuk token Turnstile.
 *
 * Berupa aturan, bukan middleware, supaya kegagalannya kembali sebagai
 * galat validasi biasa — muncul di formulir yang sedang diisi, dengan
 * isian yang tidak hilang. Middleware akan membalas 419 atau 403 dan
 * membuang seluruh ketikan pengunjung.
 *
 * Lolos sendiri ketika Turnstile belum dinyalakan atau kuncinya belum
 * dipasang, sehingga aturan ini aman dipasang lebih dulu di formulir
 * mana pun.
 */
class TurnstileValid implements ValidationRule
{
    /**
     * Nama kolom yang dipakai widget Turnstile — ditetapkan Cloudflare,
     * bukan pilihan kita.
     *
     * Tinggal di sini, bukan di layanannya, karena modul lain hanya
     * boleh menyentuh Platform lewat Contracts dan Rules — bukan
     * Services. Lihat tests/Architecture/ModuleBoundaryTest.
     */
    public const FIELD = 'cf-turnstile-response';

    /**
     * Aturan ini harus tetap berjalan ketika kolomnya TIDAK ADA.
     *
     * Laravel melewati aturan untuk kolom yang tidak terkirim, kecuali
     * aturannya menandai diri implisit. Tanpa penanda ini, robot cukup
     * menghilangkan kolom `cf-turnstile-response` dari kirimannya untuk
     * melewati penyaring sepenuhnya — dan formulirnya tetap tersimpan
     * seolah terverifikasi.
     */
    public bool $implicit = true;

    public function __construct(private readonly ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $turnstile = app(Turnstile::class);

        if (! $turnstile->enabled()) {
            return;
        }

        if ($turnstile->verify(is_string($value) ? $value : null, $this->ip)) {
            return;
        }

        $fail('Verifikasi keamanan gagal. Muat ulang halaman ini lalu coba lagi.');
    }
}
