<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform;

use App\Modules\Platform\Contracts\MediaStorage;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Services\CachedSettingStore;
use App\Modules\Platform\Services\ImageUploader;
use App\Modules\Platform\Services\LocalPrivateFileStorage;
use Illuminate\Support\ServiceProvider;

/**
 * Pengaturan sistem, audit log, dan notifikasi.
 */
class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingStore::class, CachedSettingStore::class);
        $this->app->singleton(MediaStorage::class, ImageUploader::class);
        $this->app->singleton(PrivateFileStorage::class, LocalPrivateFileStorage::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        $this->loadRoutes();
    }

    /**
     * Muat seluruh berkas route milik modul ini, bila ada.
     */
    protected function loadRoutes(): void
    {
        $routes = __DIR__.'/Routes';

        foreach (['web', 'participant', 'mentor', 'admin', 'webhook'] as $group) {
            $path = $routes."/{$group}.php";

            if (file_exists($path)) {
                $this->app->booted(fn () => require $path);
            }
        }
    }
}
