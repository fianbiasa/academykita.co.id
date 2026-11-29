<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Admin\CertificateIssuanceController;
use App\Modules\Certification\Http\Controllers\Admin\CertificateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('sertifikat', [CertificateController::class, 'index'])->name('certificates.index');

        /*
         * Segmen statis didaftarkan lebih dulu, mengikuti kebiasaan area
         * admin lain.
         *
         * Pengikatannya memakai id, bukan nomor sertifikat: nomor resmi
         * memuat garis miring, dan garis miring di dalam sebuah parameter
         * route adalah pemisah segmen — '{certificate}' akan menelan
         * '/unduh' dan '/cabut' sekaligus.
         */
        Route::get('sertifikat/terbitkan', [CertificateIssuanceController::class, 'index'])
            ->name('certificates.issue');
        Route::post('sertifikat/terbitkan', [CertificateIssuanceController::class, 'store'])
            ->name('certificates.issue.store');

        Route::get('sertifikat/{certificate:id}', [CertificateController::class, 'show'])
            ->name('certificates.show');
        Route::get('sertifikat/{certificate:id}/unduh', [CertificateController::class, 'download'])
            ->name('certificates.download');
        Route::post('sertifikat/{certificate:id}/cabut', [CertificateController::class, 'revoke'])
            ->name('certificates.revoke');
    });
