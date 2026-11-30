<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Middleware;

use App\Modules\Platform\Enums\SupportedLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menetapkan bahasa antarmuka untuk satu permintaan.
 *
 * Pilihan bahasa disimpan di sesi, bukan di cookie tersendiri atau di
 * ruas URL. Sesi sudah ada di setiap permintaan web, dan menyimpannya di
 * URL berarti menduakan setiap alamat publik — buruk untuk SEO lokal yang
 * justru menjadi alasan URL situs ini berbahasa Indonesia.
 */
class SetLocale
{
    public const SESSION_KEY = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->resolve($request)->value);

        return $next($request);
    }

    /**
     * Bahasa pilihan pengguna, atau bahasa bawaan.
     *
     * Nilai sesi tetap divalidasi ulang terhadap enum: sesi dapat berumur
     * lebih panjang daripada daftar bahasa yang didukung, dan sebuah kode
     * yang sudah dihapus tidak boleh menjatuhkan setiap halaman.
     */
    public static function resolve(Request $request): SupportedLocale
    {
        if (! $request->hasSession()) {
            return SupportedLocale::default();
        }

        $stored = $request->session()->get(self::SESSION_KEY);

        if (! is_string($stored)) {
            return SupportedLocale::default();
        }

        return SupportedLocale::tryFrom($stored) ?? SupportedLocale::default();
    }
}
