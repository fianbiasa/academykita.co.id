<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Providers;

use App\Support\AlamatSitus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Vite::useBuildDirectory('assets');

        /*
         * Di produksi, setiap alamat yang dibuat aplikasi ini berskema
         * https — tidak peduli lewat skema apa permintaannya datang.
         *
         * Pengunjung selalu membuka situs lewat https, tetapi origin
         * masih menjawab http dengan 200, dan permintaan http itulah
         * yang dipakai aplikasi sebagai cetakan saat membuat alamat
         * absolut. Satu perayap yang menyentuh http sudah cukup untuk
         * menanam "http://" di tempat yang dibaca ulang oleh orang
         * lain: cache sitemap bertahan enam jam, dan sebelum 4 Desember
         * 2026 cache menu bertahan selamanya — menu seluruh situs mati
         * diklik karena peramban memblokirnya sebagai mixed content.
         *
         * Hanya di produksi. Pengembangan berjalan di atas http, dan
         * memaksa https di sana membuat setiap tautan menunjuk ke
         * alamat yang tidak mendengarkan.
         */
        if (app()->isProduction()) {
            URL::forceScheme('https');

            /*
             * Dan setiap alamat itu lahir dari host kanonis, bukan dari
             * host yang kebetulan dipakai permintaannya.
             *
             * `route()` tanpa ini memotret host permintaan yang sedang
             * berjalan. Selama apex dan `www.` sama-sama menjawab, yang
             * terbentuk adalah alamat yang bergantung pada pintu mana
             * yang kebetulan dibuka — dan sebagian alamat itu tidak
             * dipakai sekali lalu habis, melainkan DISIMPAN di tempat
             * yang membacanya kembali berhari-hari kemudian: URL webhook
             * yang terdaftar di kirim.id, callback_url yang dikirim ke
             * gateway pembayaran, tautan di dalam email.
             *
             * Sejak Cloudflare mengalihkan apex ke `www.` pada 4
             * Desember 2026, alamat apex yang tersimpan itu dijawab 301
             * sebelum menyentuh origin. Peramban mengikutinya tanpa
             * mengeluh, sehingga tidak ada gejala di sisi manusia;
             * pengirim webhook tidak mengikutinya sama sekali. Delapan
             * webhook kirim.id gagal antara 4–11 Desember 2026 — bukan
             * karena rutenya patah, melainkan karena URL yang terdaftar
             * di sana lahir dari permintaan apex.
             *
             * Hanya di produksi, sama seperti skemanya: pengembangan
             * berjalan di host lain, dan memaku asalnya di sana membuat
             * setiap tautan menunjuk ke tempat yang tidak mendengarkan.
             */
            URL::useOrigin(AlamatSitus::asal());
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        /*
         * Relasi yang dimuat malas melempar galat di luar produksi.
         *
         * Kueri N+1 tidak pernah menggagalkan apa pun — halaman tetap
         * tampil, hanya lebih lambat seiring bertambahnya baris — sehingga
         * ia lolos dari setiap tes sampai seseorang membuka halaman daftar
         * yang sudah berisi ribuan data. Di produksi penjagaannya dimatikan:
         * relasi yang terlewat lebih baik lambat daripada menampilkan galat
         * kepada peserta.
         */
        Model::preventLazyLoading(! app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
