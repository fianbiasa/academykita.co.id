<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Providers;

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
