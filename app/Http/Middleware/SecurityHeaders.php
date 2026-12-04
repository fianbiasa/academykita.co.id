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
        foreach ($this->headers($request) as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function headers(Request $request): array
    {
        return array_filter([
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

            /*
             * Setahun berkomitmen https, dan itulah yang menutup lubang
             * 4 Desember 2026 dari sisi peramban.
             *
             * Peramban yang sudah menerima header ini menaikkan sendiri
             * setiap alamat http:// situs ini menjadi https:// sebelum
             * permintaannya berangkat. Alamat http yang terlanjur
             * tersimpan di suatu cache karena itu tidak lagi menjadi
             * mixed content yang diblokir diam-diam — ia hanya naik
             * kelas. Pengunjung yang mengetik alamat tanpa skema pun
             * tidak pernah lagi singgah di http, tempat origin ini
             * masih menjawab dengan 200.
             *
             * Hanya dikirim pada permintaan yang memang https:
             * mengirimnya lewat http dilarang spesifikasinya, dan
             * pengembangan di atas http tidak boleh ikut terkunci —
             * sekali terkirim, komitmennya tidak dapat ditarik kembali
             * dari peramban yang sudah menyimpannya.
             *
             * Tanpa `preload` dan tanpa `includeSubDomains`: keduanya
             * mengikat seluruh subdomain sekaligus, termasuk yang belum
             * ada, dan itu keputusan yang harus diambil sadar — bukan
             * ikut menumpang pada perbaikan ini.
             */
            'Strict-Transport-Security' => $request->isSecure()
                ? 'max-age=31536000'
                : null,
        ]);
    }
}
