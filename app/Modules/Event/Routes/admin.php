<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Event\Http\Controllers\Admin\AnnouncementController;
use App\Modules\Event\Http\Controllers\Admin\EventController;
use App\Modules\Event\Http\Controllers\Admin\RegistrantController;
use Illuminate\Support\Facades\Route;

/*
 * Area admin mengikat parameter berdasarkan id, bukan slug. Slug dapat
 * diubah lewat form, sehingga URL admin yang memakainya akan rusak tepat
 * setelah disimpan.
 */

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('acara', [EventController::class, 'index'])->name('events.index');
        Route::get('acara/baru', [EventController::class, 'create'])->name('events.create');
        Route::post('acara', [EventController::class, 'store'])->name('events.store');

        Route::get('acara/{event:id}/ubah', [EventController::class, 'edit'])->name('events.edit');
        Route::put('acara/{event:id}', [EventController::class, 'update'])->name('events.update');
        Route::delete('acara/{event:id}', [EventController::class, 'destroy'])->name('events.destroy');

        Route::get('acara/{event:id}/pendaftar', [RegistrantController::class, 'index'])
            ->name('events.registrants');
        /*
         * Dinamai 'download', bukan 'export': Wayfinder menurunkan nama
         * fungsi TypeScript dari nama route, dan `export` adalah kata
         * kunci JavaScript yang tidak dapat diimpor sebagai nama biasa.
         */
        Route::get('acara/{event:id}/pendaftar/ekspor', [RegistrantController::class, 'export'])
            ->name('events.registrants.download');
        Route::post('acara/{event:id}/pengumuman', [AnnouncementController::class, 'store'])
            ->name('events.announcement');

        Route::post('acara/pendaftar/{registration:id}/batal', [RegistrantController::class, 'cancel'])
            ->name('events.registrants.cancel');
        Route::post('acara/pendaftar/{registration:id}/kirim-ulang', [RegistrantController::class, 'resendTicket'])
            ->name('events.registrants.resend');
    });
