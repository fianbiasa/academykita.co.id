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
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk seluruh respons web.
 *
 * Sebelumnya tidak ada satu pun yang terpasang. Yang paling merugikan dari
 * ketiadaan itu adalah X-Frame-Options: halaman area kerja dapat disisipkan
 * ke dalam <iframe> di situs lain, dan staf yang mengira sedang menekan
 * tombol di halaman penyerang sebenarnya menekan tombol di panel admin KITA
 * — verifikasi pembayaran, pencabutan sertifikat, perubahan peran.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        /*
         * Tidak ditimpa bila sudah ada. Beberapa respons — unduhan berkas
         * privat, PDF sertifikat — menetapkan headernya sendiri, dan
         * menimpanya dapat merusak cara peramban menyajikannya.
         */
        foreach ($this->headers() as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            // Menolak seluruh penyematan ke dalam frame. KITA tidak pernah
            // menyematkan halamannya sendiri di mana pun.
            'X-Frame-Options' => 'DENY',

            // Menghentikan peramban menebak tipe berkas. Berkas yang
            // diunggah peserta disajikan lewat endpoint privat, dan tebakan
            // tipe dapat mengubah gambar palsu menjadi HTML yang dieksekusi.
            'X-Content-Type-Options' => 'nosniff',

            // Alamat halaman peserta memuat nomor pendaftaran dan token
            // verifikasi sertifikat; keduanya tidak boleh ikut terkirim ke
            // situs luar lewat header Referer.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',

            // Tidak ada fitur perangkat yang dipakai situs ini.
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];
    }
}
