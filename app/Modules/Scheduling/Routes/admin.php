<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Scheduling\Http\Controllers\Admin\BatchController;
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
        Route::get('batch', [BatchController::class, 'index'])->name('batches.index');
        Route::get('batch/baru', [BatchController::class, 'create'])->name('batches.create');
        Route::post('batch', [BatchController::class, 'store'])->name('batches.store');
        Route::get('batch/{batch:id}/ubah', [BatchController::class, 'edit'])->name('batches.edit');
        Route::put('batch/{batch:id}', [BatchController::class, 'update'])->name('batches.update');
        Route::delete('batch/{batch:id}', [BatchController::class, 'destroy'])->name('batches.destroy');
        Route::post('batch/{batch:id}/salin', [BatchController::class, 'duplicate'])->name('batches.duplicate');
    });
