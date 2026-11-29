<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Learning\Http\Controllers\Admin\CourseController;
use Illuminate\Support\Facades\Route;

/*
 * Area admin mengikat parameter berdasarkan id, bukan slug. Slug dapat
 * diubah lewat form, sehingga URL admin yang memakainya akan rusak tepat
 * setelah disimpan.
 */

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('kelas', [CourseController::class, 'index'])->name('courses.index');
        Route::get('kelas/baru', [CourseController::class, 'create'])->name('courses.create');
        Route::post('kelas', [CourseController::class, 'store'])->name('courses.store');
        Route::get('kelas/{course:id}/ubah', [CourseController::class, 'edit'])->name('courses.edit');
        Route::put('kelas/{course:id}', [CourseController::class, 'update'])->name('courses.update');
        Route::delete('kelas/{course:id}', [CourseController::class, 'destroy'])->name('courses.destroy');
    });
