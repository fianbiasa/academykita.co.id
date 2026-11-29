<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Enrollment\Http\Controllers\Participant\DashboardController;
use App\Modules\Enrollment\Http\Controllers\Participant\DocumentController;
use App\Modules\Enrollment\Http\Controllers\Participant\DocumentFileController;
use App\Modules\Enrollment\Http\Controllers\Participant\EnrollmentController;
use App\Modules\Enrollment\Http\Controllers\Participant\SessionMaterialController;
use Illuminate\Support\Facades\Route;

/*
 * Penyajian berkas pribadi.
 *
 * Middleware 'signed' memastikan tautan tidak bisa dikarang, dan URL-nya
 * dibuat berumur pendek saat dirender. 'auth' tetap wajib agar tautan yang
 * bocor pun tidak dapat dipakai pihak luar.
 */
Route::middleware(['web', 'auth', 'signed'])
    ->get('berkas/{document}', DocumentFileController::class)
    ->name('documents.show');

Route::middleware(['web', 'auth', 'verified', 'role:participant'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('sesi/{session:id}/materi', SessionMaterialController::class)
            ->name('sessions.material');

        Route::get('pendaftaran', [EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('pendaftaran/{enrollment}', [EnrollmentController::class, 'show'])->name('enrollments.show');
        Route::post('pendaftaran/{enrollment}/lanjut-bayar', [EnrollmentController::class, 'proceedToPayment'])->name('enrollments.proceed');
        Route::delete('pendaftaran/{enrollment}', [EnrollmentController::class, 'cancel'])->name('enrollments.cancel');

        Route::post('pendaftaran/{enrollment}/berkas', [DocumentController::class, 'store'])->name('documents.store');
        Route::delete('berkas/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    });

/*
 * Pendaftaran dimulai dari halaman jadwal publik, sehingga route-nya berada
 * di luar prefiks /peserta. Peserta yang belum masuk diarahkan ke login dan
 * kembali ke sini setelahnya.
 */
Route::middleware(['web', 'auth', 'verified', 'role:participant'])
    ->post('jadwal/{batch}/daftar', [EnrollmentController::class, 'store'])
    ->name('batches.enroll');
