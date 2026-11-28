<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Enrollment\Actions\CreateEnrollment;
use App\Modules\Enrollment\Contracts\EnrollmentCreator;
use App\Modules\Enrollment\Events\DocumentReviewed;
use App\Modules\Enrollment\Events\EnrollmentCreated;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Enrollment\Listeners\MarkEnrollmentPaid;
use App\Modules\Enrollment\Listeners\SendEnrollmentNotifications;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Enrollment\Policies\EnrollmentDocumentPolicy;
use App\Modules\Enrollment\Policies\EnrollmentPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Pendaftaran peserta, berkas persyaratan, dan kehadiran.
 */
class EnrollmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EnrollmentCreator::class, CreateEnrollment::class);
    }

    public function boot(): void
    {
        Event::listen(PaymentSucceeded::class, MarkEnrollmentPaid::class);

        Event::listen(EnrollmentCreated::class, [SendEnrollmentNotifications::class, 'enrollmentCreated']);
        Event::listen(DocumentReviewed::class, [SendEnrollmentNotifications::class, 'documentReviewed']);
        Event::listen(EnrollmentVerified::class, [SendEnrollmentNotifications::class, 'enrollmentVerified']);
        Event::listen(PaymentSucceeded::class, [SendEnrollmentNotifications::class, 'paymentSucceeded']);

        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(EnrollmentDocument::class, EnrollmentDocumentPolicy::class);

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
