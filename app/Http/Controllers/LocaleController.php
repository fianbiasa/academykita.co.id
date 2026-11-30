<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Modules\Platform\Enums\SupportedLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengganti bahasa antarmuka, lalu mengembalikan pengunjung ke halaman
 * yang sedang dibacanya.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $chosen = SupportedLocale::tryFrom($locale);

        if ($chosen === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $request->session()->put(SetLocale::SESSION_KEY, $chosen->value);

        return redirect()->to($this->previousUrl($request));
    }

    /**
     * Halaman asal, selama alamatnya masih milik situs ini.
     *
     * `url()->previous()` jatuh ke header Referer ketika sesi belum
     * menyimpan halaman sebelumnya, dan Referer datang dari pengunjung.
     * Tanpa pemeriksaan host, satu tautan "ganti bahasa" yang disebar dari
     * luar dapat melemparkan orang ke situs mana pun — dengan alamat
     * academykita.co.id yang terlihat sah di awal rantainya.
     */
    private function previousUrl(Request $request): string
    {
        $fallback = route('home');
        $previous = url()->previous($fallback);

        $host = parse_url($previous, PHP_URL_HOST);

        if ($host !== null && $host !== $request->getHost()) {
            return $fallback;
        }

        return $previous;
    }
}
