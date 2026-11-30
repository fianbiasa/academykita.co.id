<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Catalog\Http\Controllers\Admin\CertificationBodyController;
use App\Modules\Catalog\Http\Controllers\Admin\TrainingFieldController;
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
        Route::get('bidang', [TrainingFieldController::class, 'index'])->name('fields.index');
        Route::post('bidang', [TrainingFieldController::class, 'store'])->name('fields.store');
        Route::put('bidang/{field:id}', [TrainingFieldController::class, 'update'])->name('fields.update');
        Route::delete('bidang/{field:id}', [TrainingFieldController::class, 'destroy'])->name('fields.destroy');

        Route::get('lembaga', [CertificationBodyController::class, 'index'])->name('certification-bodies.index');
        Route::post('lembaga', [CertificationBodyController::class, 'store'])->name('certification-bodies.store');
        Route::put('lembaga/{body:id}', [CertificationBodyController::class, 'update'])->name('certification-bodies.update');
        Route::delete('lembaga/{body:id}', [CertificationBodyController::class, 'destroy'])->name('certification-bodies.destroy');

        Route::get('skema', [TrainingSchemeController::class, 'index'])->name('schemes.index');
        Route::get('skema/baru', [TrainingSchemeController::class, 'create'])->name('schemes.create');
        Route::post('skema', [TrainingSchemeController::class, 'store'])->name('schemes.store');
        Route::get('skema/{scheme:id}/ubah', [TrainingSchemeController::class, 'edit'])->name('schemes.edit');
        Route::put('skema/{scheme:id}', [TrainingSchemeController::class, 'update'])->name('schemes.update');
        Route::delete('skema/{scheme:id}', [TrainingSchemeController::class, 'destroy'])->name('schemes.destroy');
    });
