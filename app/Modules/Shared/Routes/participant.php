<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Shared\Http\Controllers\Participant\KontakController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:participant'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function (): void {
        Route::get('lengkapi-kontak', [KontakController::class, 'edit'])->name('kontak.edit');
        Route::put('lengkapi-kontak', [KontakController::class, 'update'])->name('kontak.update');
    });
