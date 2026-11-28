<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Enrollment\Http\Controllers\Participant\DocumentFileController;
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
