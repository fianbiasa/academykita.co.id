<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Affiliate\Http\Controllers\Admin\AffiliateController;
use App\Modules\Affiliate\Http\Controllers\Admin\CommissionRateController;
use App\Modules\Affiliate\Http\Controllers\Admin\PayoutController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin/afiliasi')
    ->name('admin.affiliates.')
    ->group(function (): void {
        Route::get('/', [AffiliateController::class, 'index'])->name('index');
        Route::get('baru', [AffiliateController::class, 'create'])->name('create');
        Route::post('/', [AffiliateController::class, 'store'])->name('store');
        Route::get('{affiliate:id}/ubah', [AffiliateController::class, 'edit'])->name('edit');
        Route::put('{affiliate:id}', [AffiliateController::class, 'update'])->name('update');

        Route::get('tarif', [CommissionRateController::class, 'index'])->name('rates.index');
        Route::post('tarif', [CommissionRateController::class, 'store'])->name('rates.store');
        Route::delete('tarif/{rate:id}', [CommissionRateController::class, 'destroy'])->name('rates.destroy');

        Route::get('pencairan', [PayoutController::class, 'index'])->name('payouts.index');
        Route::get('pencairan/{payout:reference}', [PayoutController::class, 'show'])->name('payouts.show');
        Route::put('pencairan/{payout:reference}', [PayoutController::class, 'update'])->name('payouts.update');
    });
