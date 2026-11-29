<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification;

use App\Modules\Certification\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Policies\AssessmentPolicy;
use App\Modules\Certification\Policies\CertificatePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Asesmen kompetensi, penerbitan dan verifikasi sertifikat.
 */
class CertificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);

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
