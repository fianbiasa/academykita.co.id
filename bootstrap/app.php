<?php
/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Middleware\EnsureContactComplete;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\PastikanAkunTerverifikasi;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleAccountEmails;
use App\Modules\Affiliate\Http\Middleware\CaptureReferral;
use App\Modules\Platform\Support\TrustedProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Situs berada di belakang Cloudflare. Tanpa baris ini seluruh
         * pengunjung terbaca ber-IP sama — lihat TrustedProxies untuk
         * akibatnya pada pembatasan laju pendaftaran.
         *
         * X-Forwarded-Host sengaja TIDAK ikut dipercaya. Cloudflare
         * tidak pernah mengirimnya, sehingga satu-satunya yang dapat
         * mengarangnya adalah pengunjung sendiri — dan dari situ lahir
         * tautan setel ulang sandi yang menunjuk ke tempat lain.
         */
        $middleware->trustProxies(
            at: TrustedProxies::ranges(),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        /*
         * `kita_vid` tidak dienkripsi. Isinya penanda acak yang tidak
         * diturunkan dari apa pun milik pengunjung dan hanya dipakai
         * menghitung pengunjung unik — tidak ada yang perlu dirahasiakan,
         * dan membiarkannya polos membuat penandanya bertahan melewati
         * pergantian kunci aplikasi. Yang mengarangnya pun hanya merusak
         * hitungannya sendiri.
         */
        $middleware->encryptCookies(except: ['sidebar_state', CaptureReferral::VISITOR_COOKIE]);

        /*
         * SetLocale mendahului HandleInertiaRequests karena middleware
         * Inertia-lah yang mengirim kamus antarmuka ke peramban; bila
         * urutannya terbalik, kamus yang terkirim adalah kamus bahasa
         * bawaan sementara halamannya sudah berganti bahasa.
         */
        $middleware->web(append: [
            SecurityHeaders::class,
            /*
             * Menangkap `?ref=` dari tautan afiliat sebelum apa pun
             * sempat mengalihkan permintaannya. Dipasang global pada
             * grup web karena tautan afiliat boleh menunjuk ke halaman
             * mana pun — beranda, detail skema, atau halaman acara.
             */
            CaptureReferral::class,
            ThrottleAccountEmails::class,
            /*
             * Sesudah ThrottleAccountEmails dan sebelum SetLocale: yang
             * dialihkannya hanyalah peserta yang sudah masuk, sehingga
             * tidak ada gunanya berjalan untuk tamu.
             */
            EnsureContactComplete::class,
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        /*
         * `verified` diganti, bukan ditambah. Bawaan Laravel hanya
         * mengenal tautan email, sedangkan peserta membuktikan kontaknya
         * lewat kode WhatsApp. Diganti di sini agar seluruh rute yang
         * sudah memakai `verified` ikut mengenalinya — menempelkan
         * middleware baru satu per satu berarti satu rute yang terlewat
         * menjadi lubang yang tidak terlihat.
         */
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'verified' => PastikanAkunTerverifikasi::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * QR presensi yang tanda tangannya sudah mati.
         *
         * Tautannya kedaluwarsa di penghujung hari sesi, dan itu memang
         * disengaja — foto QR yang beredar tidak boleh mencatatkan
         * kehadiran berminggu kemudian. Yang keliru adalah jawabannya:
         * peserta yang memindai QR sesi kemarin menerima halaman 403
         * polos, tanpa satu kata pun tentang apa yang salah, lalu
         * melapor bahwa "scan absen error". Itu yang terjadi pada 3
         * Desember 2026.
         *
         * Dibatasi pada route presensi. Tanda tangan yang gagal di
         * tempat lain — tautan berkas, setel ulang sandi — tetap 403:
         * di sana ia memang pertanda ada yang mengarang tautan.
         */
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if (! $request->routeIs('peserta.sessions.checkin')) {
                return null;
            }

            return to_route('peserta.enrollments.index')->withErrors([
                'checkin' => 'Tautan QR ini sudah tidak berlaku. QR presensi hanya '
                    .'berlaku sampai penghujung hari sesinya — mintalah QR hari ini '
                    .'kepada pengajar Anda.',
            ]);
        });
    })->create();
