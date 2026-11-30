<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi laju dua endpoint yang mengirim email atas permintaan tamu.
 *
 * Fortify membatasi laju login, 2FA, dan passkey — tetapi tidak pendaftaran
 * maupun lupa kata sandi. Keduanya terbuka untuk siapa saja tanpa sesi, dan
 * keduanya MENGIRIM EMAIL lewat kirim.id setiap kali dipanggil. Satu skrip
 * sederhana dapat menghabiskan kuota kirim lembaga dalam hitungan menit,
 * sekaligus membanjiri kotak masuk orang yang alamatnya dipakai.
 *
 * Pendaftaran juga membuat baris pengguna, sehingga tanpa batas laju ia
 * menjadi cara murah mengotori basis data.
 *
 * Dipasang pada seluruh permintaan web, bukan ditempelkan ke route-nya:
 * route itu milik Fortify, dan config `fortify.middleware` berlaku untuk
 * SELURUH route-nya — termasuk GET halaman login, yang akan ikut tercekik.
 */
class ThrottleAccountEmails
{
    /**
     * Path POST yang dibatasi, beserta jatah per menit per IP.
     *
     * Lupa kata sandi lebih ketat daripada pendaftaran: ia dapat diarahkan
     * ke alamat orang lain, sehingga penyalahgunaannya mengganggu pihak
     * ketiga, bukan hanya membuang kuota.
     *
     * @var array<string, int>
     */
    private const LIMITS = [
        'register' => 5,
        'forgot-password' => 3,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->path();

        if (! $request->isMethod('POST') || ! isset(self::LIMITS[$path])) {
            return $next($request);
        }

        /*
         * Didelegasikan ke middleware bawaan Laravel, bukan dihitung
         * sendiri: dengan begitu header Retry-After, X-RateLimit-*, dan
         * halaman 429-nya persis sama dengan pembatas laju lain di
         * aplikasi ini.
         */
        return app(ThrottleRequests::class)->handle(
            $request,
            $next,
            self::LIMITS[$path],
            1,
            'akun-email:'.$path,
        );
    }
}
