<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling;

use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Policies\BatchPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Batch pelatihan, sesi harian, dan penugasan mentor.
 */
class SchedulingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Gate::policy(Batch::class, BatchPolicy::class);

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
