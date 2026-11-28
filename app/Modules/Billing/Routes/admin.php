<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Billing\Http\Controllers\Admin\PaymentVerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('pembayaran', [PaymentVerificationController::class, 'index'])->name('payments.index');
        Route::post('pembayaran/bukti/{proof:id}/setujui', [PaymentVerificationController::class, 'approve'])->name('payments.approve');
        Route::post('pembayaran/bukti/{proof:id}/tolak', [PaymentVerificationController::class, 'reject'])->name('payments.reject');
    });
