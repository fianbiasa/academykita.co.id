<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Catalog\Http\Controllers\Admin\TrainingSchemeController;
use Illuminate\Support\Facades\Route;

/*
 * Area admin mengikat parameter berdasarkan id, bukan slug atau kode.
 * Slug dan kode dapat diubah lewat form, sehingga URL admin yang memakai
 * keduanya akan rusak tepat setelah disimpan.
 */

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('skema', [TrainingSchemeController::class, 'index'])->name('schemes.index');
        Route::get('skema/baru', [TrainingSchemeController::class, 'create'])->name('schemes.create');
        Route::post('skema', [TrainingSchemeController::class, 'store'])->name('schemes.store');
        Route::get('skema/{scheme:id}/ubah', [TrainingSchemeController::class, 'edit'])->name('schemes.edit');
        Route::put('skema/{scheme:id}', [TrainingSchemeController::class, 'update'])->name('schemes.update');
        Route::delete('skema/{scheme:id}', [TrainingSchemeController::class, 'destroy'])->name('schemes.destroy');
    });
