<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Event\Http\Controllers\CheckInController;
use App\Modules\Event\Http\Controllers\Public\EventController;
use App\Modules\Event\Http\Controllers\Public\EventRegistrationController;
use App\Modules\Event\Http\Controllers\Public\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('acara', [EventController::class, 'index'])->name('events.index');

    /*
     * Segmen statis didaftarkan lebih dulu: 'acara/tiket/...' berbagi
     * posisi kedua dengan '{event:slug}', dan route yang terdaftar
     * belakangan tidak pernah terjangkau.
     *
     * Batas lajunya ketat. Kode tiket adalah satu-satunya kunci e-tiket,
     * dan tanpa batas laju kode 16 karakter itu dapat diadu coba.
     */
    Route::middleware('throttle:20,1')->group(function (): void {
        Route::get('acara/tiket/{ticket}', [TicketController::class, 'show'])->name('events.ticket');
        Route::get('acara/tiket/{ticket}/qr', [TicketController::class, 'qr'])->name('events.ticket.qr');
    });

    Route::post('acara/{event:slug}/daftar', [EventRegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('events.register');

    Route::get('acara/{event:slug}', [EventController::class, 'show'])->name('events.show');
});

/*
 * Presensi di meja registrasi. QR pada e-tiket menunjuk ke sini, sehingga
 * petugas cukup memindainya dengan kamera ponsel — tanpa aplikasi khusus.
 * Mentor ikut diizinkan: merekalah yang menjaga meja saat acara berjalan.
 */
Route::middleware(['web', 'auth', 'verified', 'role:owner,staff,mentor'])
    ->group(function (): void {
        Route::get('presensi-acara/{ticket}', [CheckInController::class, 'show'])
            ->name('events.checkin');
        Route::post('presensi-acara/{ticket}', [CheckInController::class, 'store'])
            ->name('events.checkin.store');
    });
