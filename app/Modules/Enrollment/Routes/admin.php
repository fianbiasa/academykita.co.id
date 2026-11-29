<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Enrollment\Http\Controllers\Admin\DocumentReviewController;
use App\Modules\Enrollment\Http\Controllers\Admin\EnrollmentController;
use App\Modules\Enrollment\Http\Controllers\Admin\ManualEnrollmentController;
use Illuminate\Support\Facades\Route;

/*
 * Area admin mengikat parameter berdasarkan nomor pendaftaran, yang bersifat
 * tetap dan tidak pernah diubah lewat form.
 */
Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('pendaftaran', [EnrollmentController::class, 'index'])->name('enrollments.index');

        /*
         * Didaftarkan sebelum 'pendaftaran/{enrollment}' karena URI statis
         * harus menang atas parameter — kalau tidak, '/pendaftaran/manual'
         * akan dicari sebagai nomor pendaftaran dan selalu 404.
         */
        Route::get('pendaftaran/manual', [ManualEnrollmentController::class, 'create'])->name('enrollments.manual.create');
        Route::post('pendaftaran/manual', [ManualEnrollmentController::class, 'store'])->name('enrollments.manual.store');
        Route::post('pendaftaran/impor', [ManualEnrollmentController::class, 'import'])->name('enrollments.manual.import');

        Route::get('pendaftaran/{enrollment}', [EnrollmentController::class, 'show'])->name('enrollments.show');
        Route::post('pendaftaran/{enrollment}/verifikasi', [EnrollmentController::class, 'verify'])->name('enrollments.verify');
        Route::post('pendaftaran/{enrollment}/batal', [EnrollmentController::class, 'cancel'])->name('enrollments.cancel');
        Route::get('batch/{batch:id}/peserta.csv', [EnrollmentController::class, 'export'])->name('enrollments.export');

        Route::get('berkas', [DocumentReviewController::class, 'index'])->name('documents.index');
        Route::post('berkas/{document:id}/setujui', [DocumentReviewController::class, 'approve'])->name('documents.approve');
        Route::post('berkas/{document:id}/tolak', [DocumentReviewController::class, 'reject'])->name('documents.reject');
    });
