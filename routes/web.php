<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Shared\Http\Controllers\DashboardRedirectController;
use Illuminate\Support\Facades\Route;

/*
 * Route publik, peserta, mentor, dan admin dimuat oleh masing-masing modul
 * lewat ServiceProvider-nya. Berkas ini hanya memuat beranda, pengalihan
 * dashboard, dan route pengaturan bawaan starter kit.
 *
 * Lihat docs/ARSITEKTUR.md §4.
 */

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])
    ->get('dashboard', DashboardRedirectController::class)
    ->name('dashboard');

require __DIR__.'/settings.php';
