<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireTwoFactorForStaff;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        /*
         * SetLocale mendahului HandleInertiaRequests karena middleware
         * Inertia-lah yang mengirim kamus antarmuka ke peramban; bila
         * urutannya terbalik, kamus yang terkirim adalah kamus bahasa
         * bawaan sementara halamannya sudah berganti bahasa.
         */
        $middleware->web(append: [
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        /*
         * Pemaksaan 2FA dipasang pada seluruh permintaan web, bukan
         * ditempelkan per route. Area kerja staf tersebar di sepuluh
         * berkas route milik modul masing-masing; satu berkas yang
         * terlupa berarti satu pintu yang tetap terbuka.
         */
        $middleware->web(append: [RequireTwoFactorForStaff::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
