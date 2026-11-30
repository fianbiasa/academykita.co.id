<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Learning\Http\Controllers\Public\CoursePurchaseController;
use Illuminate\Support\Facades\Route;

/*
 * Pembelian kelas online. Terbuka bagi tamu agar tombol Beli dapat
 * ditekan langsung dari halaman publik; controller-nya yang mengalihkan
 * ke halaman masuk, bukan middleware — supaya pesannya menjelaskan
 * mengapa, bukan sekadar melempar ke formulir login.
 */
Route::middleware('web')
    ->post('kelas/{course}/beli', [CoursePurchaseController::class, 'store'])
    ->name('courses.purchase');
