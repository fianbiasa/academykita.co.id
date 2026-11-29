<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

/*
 * Dashboard admin dan mentor. Dashboard peserta didaftarkan modul Enrollment
 * karena isinya memang berpusat pada pendaftaran — Shared tidak boleh
 * bergantung pada modul domain.
 */

Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
    Route::middleware('role:owner,staff')
        ->get('admin', DashboardController::class)
        ->name('admin.dashboard');

    /*
     * Perusahaan klien. Controller-nya di composition root karena memadukan
     * Corporate dan Enrollment; rutenya ikut di sini agar tidak menitip di
     * modul yang tidak memilikinya.
     */
    Route::middleware('role:owner,staff')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('perusahaan', [CompanyController::class, 'index'])->name('companies.index');
            Route::post('perusahaan', [CompanyController::class, 'store'])->name('companies.store');
            Route::put('perusahaan/{company:id}', [CompanyController::class, 'update'])->name('companies.update');
            Route::delete('perusahaan/{company:id}', [CompanyController::class, 'destroy'])->name('companies.destroy');
        });

    Route::middleware('role:mentor')
        ->get('mentor', fn () => inertia('mentor/dashboard'))
        ->name('mentor.dashboard');

});
