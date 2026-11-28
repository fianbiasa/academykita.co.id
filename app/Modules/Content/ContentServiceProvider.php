<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content;

use Illuminate\Support\ServiceProvider;

/**
 * Blog, halaman statis, event, FAQ, testimoni, dan mitra.
 */
class ContentServiceProvider extends ServiceProvider
{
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
