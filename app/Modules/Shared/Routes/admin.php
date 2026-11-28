<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Shared\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
 * Manajemen akun hanya untuk Owner. Staf menjalankan operasional, tetapi
 * tidak boleh mengubah peran atau menonaktifkan akun orang lain.
 */
Route::middleware(['web', 'auth', 'verified', 'role:owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    });
