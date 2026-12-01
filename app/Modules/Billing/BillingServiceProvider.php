<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing;

use App\Modules\Billing\Actions\CreatePayment;
use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Listeners\MarkInvoicePaidAtProvider;
use App\Modules\Billing\Listeners\NotifyPayerByWhatsApp;
use App\Modules\Billing\Listeners\NotifyStaffOfPayment;
use App\Modules\Billing\Listeners\ReportConversionToProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Pembayaran, bukti transfer, dan integrasi payment gateway.
 */
class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentCreator::class, CreatePayment::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Event::listen(PaymentSucceeded::class, MarkInvoicePaidAtProvider::class);
        Event::listen(PaymentSucceeded::class, ReportConversionToProvider::class);
        Event::listen(PaymentSucceeded::class, NotifyStaffOfPayment::class);
        Event::listen(PaymentSucceeded::class, NotifyPayerByWhatsApp::class);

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
