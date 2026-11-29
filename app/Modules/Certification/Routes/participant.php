<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Certification\Http\Controllers\Participant\CertificateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:participant'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function (): void {
        Route::get('sertifikat', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('sertifikat/{certificate:id}/unduh', [CertificateController::class, 'download'])
            ->name('certificates.download');
    });
