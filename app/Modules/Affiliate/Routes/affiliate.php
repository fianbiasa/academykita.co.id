<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Affiliate\Http\Controllers\Affiliate\BankDetailController;
use App\Modules\Affiliate\Http\Controllers\Affiliate\DashboardController;
use App\Modules\Affiliate\Http\Controllers\Affiliate\PayoutRequestController;
use App\Modules\Affiliate\Http\Middleware\EnsureAffiliate;
use Illuminate\Support\Facades\Route;

/*
 * Area afiliat. Tidak dijaga peran melainkan oleh ADANYA profil afiliat:
 * afiliasi adalah profil yang menempel pada akun, sehingga seorang mentor
 * atau peserta dapat sekaligus menjadi afiliat tanpa kehilangan aksesnya
 * yang lain.
 */
Route::middleware(['web', 'auth', 'verified', EnsureAffiliate::class])
    ->prefix('afiliasi')
    ->name('affiliate.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('pencairan', [PayoutRequestController::class, 'store'])->name('payouts.store');
        Route::get('rekening', [BankDetailController::class, 'edit'])->name('bank.edit');
        Route::put('rekening', [BankDetailController::class, 'update'])->name('bank.update');
    });
