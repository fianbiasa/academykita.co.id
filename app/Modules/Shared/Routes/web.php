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
 * Dashboard per peran. Isinya diisi modul masing-masing pada fase berikutnya;
 * di F0 ketiganya cukup merender halaman placeholder agar pengalihan setelah
 * login punya tujuan yang valid.
 */

Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
    Route::middleware('role:owner,staff')
        ->get('admin', DashboardController::class)
        ->name('admin.dashboard');

    Route::middleware('role:mentor')
        ->get('mentor', fn () => inertia('mentor/dashboard'))
        ->name('mentor.dashboard');

    Route::middleware('role:participant')
        ->get('peserta', fn () => inertia('participant/dashboard'))
        ->name('peserta.dashboard');
});
