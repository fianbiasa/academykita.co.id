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
