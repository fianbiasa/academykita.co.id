<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Corporate\Http\Controllers\Admin\CorporateInquiryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('korporat', [CorporateInquiryController::class, 'index'])->name('inquiries.index');
        Route::put('korporat/{inquiry}', [CorporateInquiryController::class, 'update'])->name('inquiries.update');
    });
