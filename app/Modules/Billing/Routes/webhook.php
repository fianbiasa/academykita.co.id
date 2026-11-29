<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Billing\Http\Controllers\Webhook\DuitkuCallbackController;
use Illuminate\Support\Facades\Route;

/*
 * Callback server-to-server dari Duitku.
 *
 * Tanpa middleware 'web': tidak ada sesi, dan verifikasi CSRF tidak berlaku
 * karena pengirimnya bukan peramban. Keamanannya bersandar sepenuhnya pada
 * tanda tangan MD5 yang dihitung dengan kunci API merchant.
 */
Route::middleware('throttle:120,1')
    ->post('webhook/duitku', DuitkuCallbackController::class)
    ->name('webhook.duitku');
