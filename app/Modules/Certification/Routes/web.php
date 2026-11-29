<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Certification\Http\Controllers\Public\VerificationController;
use Illuminate\Support\Facades\Route;

/*
 * Verifikasi publik. Terbuka tanpa login — justru itu gunanya: perusahaan
 * dan auditor harus dapat memeriksa sebuah sertifikat tanpa punya akun.
 *
 * Batas lajunya ketat. Halaman ini satu-satunya tempat nomor sertifikat
 * dapat ditebak-tebak dari luar, dan tanpa batas laju seluruh korpus
 * sertifikat dapat disapu dengan skrip sederhana.
 */
Route::middleware(['web', 'throttle:10,1'])
    ->group(function (): void {
        Route::get('verifikasi', [VerificationController::class, 'index'])->name('certificates.verify.form');
        Route::post('verifikasi', [VerificationController::class, 'lookup'])->name('certificates.verify.lookup');
        Route::get('verifikasi/{token}', [VerificationController::class, 'show'])->name('certificates.verify');
    });
