<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Billing\Http\Controllers\Webhook\DuitkuCallbackController;
use App\Modules\Billing\Http\Controllers\Webhook\QrisCallbackController;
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

/*
 * Webhook server-to-server dari QRIS Gateway.
 *
 * Tanpa middleware 'web' dengan alasan yang sama: pengirimnya bukan
 * peramban, tidak ada sesi, dan verifikasi CSRF tidak berlaku.
 * Keamanannya bersandar pada HMAC-SHA256 atas stempel waktu dan badan
 * mentah, dengan webhook secret sebagai kunci.
 *
 * Batas lajunya lebih longgar daripada 60/menit milik gateway: satu
 * tagihan dapat memicu `payment.paid` beserta pengulangannya, dan
 * menolak webhook yang sah hanya memperlambat pelunasan peserta.
 */
Route::middleware('throttle:120,1')
    ->post('webhook/qris', QrisCallbackController::class)
    ->name('webhook.qris');
