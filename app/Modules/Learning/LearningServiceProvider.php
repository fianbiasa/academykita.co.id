<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Learning\Console\BackfillCourseAccess;
use App\Modules\Learning\Listeners\GrantCourseAccessOnPurchase;
use App\Modules\Learning\Listeners\GrantCourseAccessOnVerification;
use App\Modules\Learning\Listeners\NotifyCoursePurchase;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Policies\CoursePolicy;
use App\Modules\Learning\Policies\LessonPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Kelas online: course, modul, pelajaran, kuis, dan progres.
 */
class LearningServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Event::listen(EnrollmentVerified::class, GrantCourseAccessOnVerification::class);

        /*
         * Kelas yang dibeli langsung tidak menyertai batch mana pun,
         * sehingga aksesnya tidak lahir dari verifikasi pendaftaran.
         * Pelunasan tagihannya yang membuka kelas.
         */
        Event::listen(PaymentSucceeded::class, GrantCourseAccessOnPurchase::class);
        Event::listen(PaymentSucceeded::class, NotifyCoursePurchase::class);

        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(Lesson::class, LessonPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([BackfillCourseAccess::class]);
        }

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
