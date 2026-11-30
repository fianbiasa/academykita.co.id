<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Middleware;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Services\ClickRecorder;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menangkap `?ref=KODE` dari tautan afiliat dan menyimpannya di peramban.
 *
 * Atribusinya **last-click**: tautan yang diklik paling akhir menimpa
 * yang sebelumnya. Itu pilihan sadar — afiliat yang berhasil membawa
 * pengunjung pada kunjungan terakhir sebelum mendaftar adalah yang
 * mendorong keputusannya, dan aturan ini jauh lebih mudah dijelaskan
 * kepada afiliat daripada first-click.
 *
 * Kodenya diperiksa ke basis data lebih dahulu. Tanpa itu, siapa pun
 * dapat menitipkan string apa saja ke dalam cookie pengunjung lain.
 */
class CaptureReferral
{
    public const COOKIE = 'kita_ref';

    /**
     * Penanda pengunjung. Nilainya acak, tidak diturunkan dari apa pun
     * milik orangnya, dan hanya dipakai menghitung pengunjung unik.
     */
    public const VISITOR_COOKIE = 'kita_vid';

    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->query('ref');

        if (! is_string($code) || $code === '' || mb_strlen($code) > 32) {
            return $next($request);
        }

        $affiliate = Affiliate::query()->active()->where('code', $code)->first();

        /** @var Response $response */
        $response = $next($request);

        if ($affiliate === null) {
            return $response;
        }

        /*
         * Penanda pengunjung dibuat sekali lalu dipakai terus.
         *
         * Dulu sidik jarinya diturunkan dari alamat IP. Produksi berjalan
         * di balik proxy hosting bersama tanpa konfigurasi trusted proxy,
         * sehingga seluruh pengunjung berbagi satu alamat — dan dua orang
         * berbeda terhitung sebagai satu pengunjung unik.
         */
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (! is_string($visitorId) || mb_strlen($visitorId) !== 32) {
            $visitorId = Str::random(32);

            $response->headers->setCookie(Cookie::create(
                name: self::VISITOR_COOKIE,
                value: $visitorId,
                expire: now()->addYear(),
                path: '/',
                secure: $request->isSecure(),
                httpOnly: true,
                sameSite: Cookie::SAMESITE_LAX,
            ));
        }

        /*
         * Hanya pemuatan halaman penuh yang dihitung sebagai klik.
         *
         * Permintaan Inertia membawa header X-Inertia dan menuju URL yang
         * SAMA, lengkap dengan `?ref=`. Beranda punya dua grup prop
         * tertunda, sehingga satu kali membuka tautan rujukan menghasilkan
         * tiga permintaan — dan sebelum penyaring ini, tiga baris klik.
         * Jumlah kliknya menggelembung tiga kali lipat, dan tingkat
         * konversinya tampak tiga kali lebih buruk daripada kenyataannya.
         */
        if (! $request->hasHeader('X-Inertia')) {
            app(ClickRecorder::class)->record($affiliate, $request, $visitorId);
        }

        $days = max(1, (int) (setting('affiliate.cookie_days') ?? 30));

        /*
         * Ikut terenkripsi oleh EncryptCookies seperti cookie lain —
         * tidak dikecualikan. Isinya memang hanya kode yang tercetak di
         * URL publik, jadi kerahasiaannya bukan inti persoalan; yang
         * berguna adalah MAC-nya, yang membuat kode di dalam cookie tidak
         * dapat dikarang tanpa kunci aplikasi.
         *
         * httpOnly menutup pembacaan oleh skrip pihak ketiga, dan SameSite
         * Lax tetap mengizinkan cookie ikut saat pengunjung mengklik
         * tautan afiliat dari situs atau aplikasi pesan lain — justru
         * jalur utama datangnya rujukan.
         */
        $response->headers->setCookie(Cookie::create(
            name: self::COOKIE,
            value: $affiliate->code,
            expire: now()->addDays($days),
            path: '/',
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: Cookie::SAMESITE_LAX,
        ));

        return $response;
    }
}
