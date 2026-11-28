<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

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

    Route::middleware('role:mentor')
        ->get('mentor', fn () => inertia('mentor/dashboard'))
        ->name('mentor.dashboard');

});
