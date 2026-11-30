<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate;

use App\Modules\Affiliate\Console\MatureCommissions;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliatePayout;
use App\Modules\Affiliate\Policies\AffiliatePayoutPolicy;
use App\Modules\Affiliate\Policies\AffiliatePolicy;
use App\Modules\Affiliate\Services\CommissionCanceller;
use App\Modules\Affiliate\Services\CommissionRecorder;
use App\Modules\Affiliate\Services\ReferralAttributor;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Event\Models\EventRegistration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event as EventDispatcher;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Program afiliasi: mitra B2B yang merujuk peserta dan mendapat komisi.
 *
 * Tersambung ke modul lain hanya lewat dua seam yang sudah ada —
 * `EnrollmentVerified` dan `PaymentSucceeded` — ditambah pengamat model
 * Eloquent. Tidak ada satu baris pun di Enrollment, Billing, maupun Event
 * yang perlu diubah agar afiliasi berjalan, dan mencabut modul ini tidak
 * meninggalkan bekas di sana.
 */
class AffiliateServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        $this->registerAttribution();
        $this->registerCommissionLifecycle();

        Gate::policy(Affiliate::class, AffiliatePolicy::class);
        Gate::policy(AffiliatePayout::class, AffiliatePayoutPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([MatureCommissions::class]);
        }

        $this->loadRoutes();
    }

    /**
     * Atribusi ditempelkan saat transaksinya LAHIR.
     *
     * Dipasang sebagai pengamat model, bukan dengan menyisipkan panggilan
     * ke dalam controller Enrollment dan Event. Keduanya tidak perlu tahu
     * bahwa program afiliasi ada.
     */
    private function registerAttribution(): void
    {
        $attribute = function (Model $model): void {
            // Hanya saat ada permintaan HTTP: cookie rujukan tidak pernah
            // ada pada perintah Artisan, seeder, maupun antrean.
            if ($this->app->runningInConsole()) {
                return;
            }

            app(ReferralAttributor::class)->attribute($model);
        };

        Enrollment::created($attribute);
        EventRegistration::created($attribute);
    }

    private function registerCommissionLifecycle(): void
    {
        EventDispatcher::listen(
            EnrollmentVerified::class,
            fn (EnrollmentVerified $event) => app(CommissionRecorder::class)->forEnrollment($event->enrollment),
        );

        EventDispatcher::listen(
            PaymentSucceeded::class,
            fn (PaymentSucceeded $event) => app(CommissionRecorder::class)->forPayment($event->payment),
        );

        /*
         * Pembatalan. Komisi yang masih dalam masa tahan gugur mengikuti
         * transaksinya; yang sudah matang tidak tersentuh di sini, karena
         * uangnya sudah dinyatakan menjadi hak afiliat.
         */
        Enrollment::updated(function (Enrollment $enrollment): void {
            if (! $enrollment->wasChanged('status')) {
                return;
            }

            if (in_array($enrollment->status, [EnrollmentStatus::Cancelled, EnrollmentStatus::Refunded], true)) {
                app(CommissionCanceller::class)->cancelFor(
                    $enrollment,
                    'Pendaftaran '.$enrollment->status->value,
                );
            }
        });

        Payment::updated(function (Payment $payment): void {
            if (! $payment->wasChanged('status')) {
                return;
            }

            if (! in_array($payment->status, [PaymentStatus::Refunded, PaymentStatus::Cancelled], true)) {
                return;
            }

            $payable = $payment->payable;

            if ($payable !== null) {
                app(CommissionCanceller::class)->cancelFor(
                    $payable,
                    'Pembayaran '.$payment->status->value,
                );
            }
        });
    }

    private function loadRoutes(): void
    {
        $routes = __DIR__.'/Routes';

        foreach (['web', 'admin', 'affiliate'] as $group) {
            $path = $routes."/{$group}.php";

            if (file_exists($path)) {
                $this->app->booted(fn () => require $path);
            }
        }
    }
}
