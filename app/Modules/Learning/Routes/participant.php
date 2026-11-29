<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Learning\Http\Controllers\Participant\CourseController;
use App\Modules\Learning\Http\Controllers\Participant\LessonAttachmentController;
use App\Modules\Learning\Http\Controllers\Participant\LessonProgressController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:participant'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function (): void {
        Route::get('kelas', [CourseController::class, 'index'])->name('courses.index');

        /*
         * Segmen statis didaftarkan lebih dulu. 'kelas/pelajaran/...'
         * berbagi posisi kedua dengan '{course:slug}', dan route yang
         * terdaftar belakangan tidak pernah terjangkau.
         */
        Route::post('kelas/pelajaran/{lesson:id}/progres', [LessonProgressController::class, 'store'])
            ->name('lessons.progress');
        Route::put('kelas/pelajaran/{lesson:id}/catatan', [LessonProgressController::class, 'note'])
            ->name('lessons.note');
        Route::get('kelas/pelajaran/{lesson:id}/lampiran', LessonAttachmentController::class)
            ->name('lessons.attachment');

        Route::get('kelas/{course:slug}', [CourseController::class, 'show'])->name('courses.show');
        Route::get('kelas/{course:slug}/{lesson}', [CourseController::class, 'lesson'])
            ->name('courses.lesson');
    });
