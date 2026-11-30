<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Providers;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Mendaftarkan seluruh modul domain aplikasi.
 *
 * Urutan daftar ini mencerminkan arah ketergantungan antar modul:
 * Shared lebih dulu, lalu modul yang bergantung padanya.
 * Lihat dokumentasi/ARSITEKTUR.md §3 untuk grafik ketergantungan lengkapnya.
 */
class ModuleServiceProvider extends ServiceProvider
{
    /**
     * @var list<string>
     */
    public const MODULES = [
        'Shared',
        'Catalog',
        'Scheduling',
        'Enrollment',
        'Billing',
        'Learning',
        'Certification',
        'Corporate',
        'Event',
        'Affiliate',
        /*
         * Content didaftarkan menjelang akhir dengan sengaja: route
         * `{page}` miliknya menangkap satu segmen apa pun di akar, dan
         * modul mana pun yang didaftarkan sesudahnya akan kehilangan
         * route akarnya — ditelan sebagai "halaman statis yang tidak
         * ditemukan". Dijaga ModuleRouteOrderTest.
         */
        /*
         * Platform mendahului Content sejak panduan area kerja menempati
         * /docs — satu segmen di akar, persis yang ditelan `{page}`.
         */
        'Platform',
        'Content',
    ];

    public function register(): void
    {
        foreach (self::MODULES as $module) {
            $this->app->register("App\\Modules\\{$module}\\{$module}ServiceProvider");
        }
    }

    public function boot(): void
    {
        $this->resolveModuleFactories();
    }

    /**
     * Ajari Eloquent memetakan model dan factory di dalam modul.
     *
     * Penebak bawaan Laravel memetakan App\Models\Foo ke Database\Factories\FooFactory.
     * Pada struktur modular, model berada di App\Modules\X\Models\Foo sehingga penebak
     * bawaan menghasilkan Database\Factories\Modules\X\Models\FooFactory yang tidak ada.
     */
    protected function resolveModuleFactories(): void
    {
        Factory::guessFactoryNamesUsing($this->factoryNameFor(...));
        Factory::guessModelNamesUsing($this->modelNameFor(...));
    }

    /**
     * @param  class-string<Model>  $modelName
     * @return class-string<Factory<Model>>
     */
    protected function factoryNameFor(string $modelName): string
    {
        $candidate = str_starts_with($modelName, 'App\\Modules\\')
            ? str_replace('\\Models\\', '\\Database\\Factories\\', $modelName).'Factory'
            : 'Database\\Factories\\'.class_basename($modelName).'Factory';

        if (! is_subclass_of($candidate, Factory::class)) {
            throw new InvalidArgumentException(
                "Factory untuk model {$modelName} tidak ditemukan. Diharapkan: {$candidate}",
            );
        }

        return $candidate;
    }

    /**
     * @param  Factory<Model>  $factory
     * @return class-string<Model>
     */
    protected function modelNameFor(Factory $factory): string
    {
        $factoryName = $factory::class;

        $candidate = str_starts_with($factoryName, 'App\\Modules\\')
            ? Str::replaceLast(
                'Factory',
                '',
                str_replace('\\Database\\Factories\\', '\\Models\\', $factoryName),
            )
            : 'App\\Models\\'.Str::replaceLast('Factory', '', class_basename($factoryName));

        if (! is_subclass_of($candidate, Model::class)) {
            throw new InvalidArgumentException(
                "Model untuk factory {$factoryName} tidak ditemukan. Diharapkan: {$candidate}",
            );
        }

        return $candidate;
    }
}
