<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Billing\Http\Controllers\Participant\PaymentController;
use App\Modules\Billing\Http\Controllers\Participant\ProofFileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'signed'])
    ->get('bukti-transfer/{proof}', ProofFileController::class)
    ->name('payments.proof');

Route::middleware(['web', 'auth', 'verified', 'role:participant'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function (): void {
        Route::get('pembayaran', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('pembayaran/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('pembayaran/{payment}/cara', [PaymentController::class, 'chooseProvider'])->name('payments.provider');
        Route::post('pembayaran/{payment}/kanal', [PaymentController::class, 'chooseChannel'])->name('payments.channel');
        Route::post('pembayaran/{payment}/bukti', [PaymentController::class, 'storeProof'])->name('payments.proof.store');
    });
