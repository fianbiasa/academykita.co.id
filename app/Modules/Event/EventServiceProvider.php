<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Event\Listeners\ConfirmRegistrationOnPayment;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Event\Policies\EventPolicy;
use App\Modules\Event\Policies\EventRegistrationPolicy;
use Illuminate\Support\Facades\Event as EventDispatcher;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Seminar, workshop, webinar, dan gathering: dari halaman publiknya
 * sampai pendaftaran, e-tiket, dan presensi di lokasi.
 *
 * Berdiri terpisah dari Content meski dokumentasi/ARSITEKTUR.md sempat
 * menempatkannya di sana. Hampir seluruh isinya — kuota, pembayaran,
 * tiket, check-in, ekspor — bukan pekerjaan redaksional, dan menaruhnya
 * di Content berarti memberi Post, Page, dan Faq izin permanen
 * mengimpor Billing: penjagaan batas modul berlaku per modul, bukan per
 * kelas.
 */
class EventServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        EventDispatcher::listen(PaymentSucceeded::class, ConfirmRegistrationOnPayment::class);

        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(EventRegistration::class, EventRegistrationPolicy::class);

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
