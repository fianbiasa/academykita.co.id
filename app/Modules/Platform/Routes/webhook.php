<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Platform\Http\Controllers\Webhook\KirimEmailWebhookController;
use App\Modules\Platform\Http\Controllers\Webhook\KirimNotifWebhookController;
use Illuminate\Support\Facades\Route;

/*
 * Callback server-to-server dari kirim.id.
 *
 * Tanpa middleware 'web': tidak ada sesi, dan verifikasi CSRF tidak berlaku
 * karena pengirimnya bukan peramban. Keamanannya bersandar sepenuhnya pada
 * tanda tangan HMAC.
 */
Route::middleware('throttle:120,1')->group(function (): void {
    Route::post('webhook/kirim/notif', KirimNotifWebhookController::class)
        ->name('webhook.kirim.notif');

    Route::post('webhook/kirim/email', KirimEmailWebhookController::class)
        ->name('webhook.kirim.email');
});
