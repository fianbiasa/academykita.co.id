<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Learning\Http\Controllers\Admin\CourseBuilderController;
use App\Modules\Learning\Http\Controllers\Admin\CourseController;
use App\Modules\Learning\Http\Controllers\Admin\CourseModuleController;
use App\Modules\Learning\Http\Controllers\Admin\LessonController;
use Illuminate\Support\Facades\Route;

/*
 * Area admin mengikat parameter berdasarkan id, bukan slug. Slug dapat
 * diubah lewat form, sehingga URL admin yang memakainya akan rusak tepat
 * setelah disimpan.
 */

/*
 * Mentor ikut masuk, tetapi hanya untuk kelas yang ia buat sendiri —
 * penyaringannya ada di controller, lewat MembatasiKelasMentor. Mentor
 * juga tidak dapat menerbitkan kelas, menentukan harganya, maupun
 * mengubah tipe aksesnya: ketiganya keputusan lembaga, bukan
 * pengajaran.
 */
Route::middleware(['web', 'auth', 'verified', 'role:owner,staff,mentor'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('kelas', [CourseController::class, 'index'])->name('courses.index');
        Route::get('kelas/baru', [CourseController::class, 'create'])->name('courses.create');
        Route::post('kelas', [CourseController::class, 'store'])->name('courses.store');
        Route::get('kelas/{course:id}/ubah', [CourseController::class, 'edit'])->name('courses.edit');
        Route::put('kelas/{course:id}', [CourseController::class, 'update'])->name('courses.update');
        Route::delete('kelas/{course:id}', [CourseController::class, 'destroy'])->name('courses.destroy');

        /*
         * Segmen statis didaftarkan lebih dulu. 'kelas/modul/...' dan
         * 'kelas/pelajaran/...' tidak bertabrakan dengan 'kelas/{course}',
         * tetapi menaruhnya setelah route berparameter membuat urutannya
         * bergantung pada bentuk URL — bukan pada aturan yang terlihat.
         */
        Route::get('kelas/{course:id}/susun', [CourseBuilderController::class, 'show'])->name('courses.builder');
        Route::put('kelas/{course:id}/urutan', [CourseBuilderController::class, 'reorder'])->name('courses.reorder');

        Route::post('kelas/{course:id}/modul', [CourseModuleController::class, 'store'])->name('modules.store');
        Route::put('kelas/modul/{module:id}', [CourseModuleController::class, 'update'])->name('modules.update');
        Route::delete('kelas/modul/{module:id}', [CourseModuleController::class, 'destroy'])->name('modules.destroy');

        Route::post('kelas/modul/{module:id}/pelajaran', [LessonController::class, 'store'])->name('lessons.store');
        Route::put('kelas/pelajaran/{lesson:id}', [LessonController::class, 'update'])->name('lessons.update');
        Route::delete('kelas/pelajaran/{lesson:id}', [LessonController::class, 'destroy'])->name('lessons.destroy');
    });
