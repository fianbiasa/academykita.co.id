<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform;

use App\Modules\Platform\Contracts\ConversionTracker;
use App\Modules\Platform\Contracts\EmailSender;
use App\Modules\Platform\Contracts\InvoiceIssuer;
use App\Modules\Platform\Contracts\MediaStorage;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Platform\Contracts\PushNotifier;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Services\CachedSettingStore;
use App\Modules\Platform\Services\ImageUploader;
use App\Modules\Platform\Services\Kirim\KirimConversionTracker;
use App\Modules\Platform\Services\Kirim\KirimEmailSender;
use App\Modules\Platform\Services\Kirim\KirimInvoiceIssuer;
use App\Modules\Platform\Services\Kirim\KirimPushNotifier;
use App\Modules\Platform\Services\Kirim\NullConversionTracker;
use App\Modules\Platform\Services\Kirim\NullEmailSender;
use App\Modules\Platform\Services\Kirim\NullInvoiceIssuer;
use App\Modules\Platform\Services\Kirim\NullPushNotifier;
use App\Modules\Platform\Services\LocalPrivateFileStorage;
use App\Modules\Platform\Services\OperationalMailer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;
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

        $this->app->singleton(OperationalMail::class, OperationalMailer::class);

        $this->registerNotificationServices();
    }

    /**
     * Implementasi kirim.id dipakai hanya bila integrasinya benar-benar
     * terkonfigurasi. Selama belum, pengganti kosong yang mencatat ke log
     * dipakai — aplikasi tetap berjalan penuh tanpa kunci API.
     */
    protected function registerNotificationServices(): void
    {
        $this->app->singleton(EmailSender::class, function ($app): EmailSender {
            $sender = $app->make(KirimEmailSender::class);

            return $sender->isConfigured() ? $sender : new NullEmailSender;
        });

        $this->app->singleton(PushNotifier::class, function ($app): PushNotifier {
            $notifier = $app->make(KirimPushNotifier::class);

            return $notifier->isConfigured() ? $notifier : new NullPushNotifier;
        });

        $this->app->singleton(InvoiceIssuer::class, function ($app): InvoiceIssuer {
            $issuer = $app->make(KirimInvoiceIssuer::class);

            return $issuer->isConfigured() ? $issuer : new NullInvoiceIssuer;
        });

        $this->app->singleton(ConversionTracker::class, function ($app): ConversionTracker {
            $tracker = $app->make(KirimConversionTracker::class);

            return $tracker->isConfigured() ? $tracker : new NullConversionTracker;
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        $this->loadRoutes();
        $this->shareConversionScript();
    }

    /**
     * Menyediakan data skrip pelacakan konversi untuk template akar.
     *
     * Dipasang sebagai view composer, bukan View::share, agar pengaturannya
     * dibaca saat halaman benar-benar dirender — bukan pada setiap perintah
     * artisan yang kebetulan memuat ServiceProvider ini.
     */
    protected function shareConversionScript(): void
    {
        ViewFactory::composer('app', function (View $view): void {
            $settings = $this->app->make(SettingStore::class);

            $key = $settings->get(KirimConversionTracker::KEY_SETTING);
            $domain = $settings->get(KirimConversionTracker::DOMAIN_SETTING);

            $view->with([
                'kirimTrackingScript' => KirimConversionTracker::SCRIPT_URL,
                'kirimTrackingKey' => is_string($key) && $key !== '' ? $key : null,
                'kirimTrackingDomain' => is_string($domain) && $domain !== '' ? $domain : null,
            ]);
        });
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
