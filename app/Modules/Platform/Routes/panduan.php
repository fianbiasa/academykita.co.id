<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Platform\Http\Controllers\Admin\PanduanController;
use Illuminate\Support\Facades\Route;

/*
 * Di luar awalan /admin atas permintaan: alamatnya pendek dan mudah
 * dibacakan lewat telepon. Perlindungannya tetap sama — masuk, email
 * terverifikasi, dan berperan Owner atau Staf.
 */
Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('docs')
    ->name('docs.')
    ->group(function (): void {
        Route::get('/', [PanduanController::class, 'index'])->name('index');
        Route::get('{slug}', [PanduanController::class, 'show'])->name('show');
    });
