<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Public\PageController;
use Illuminate\Support\Facades\Route;

/*
 * Halaman statis dengan URL akar (/kebijakan-privasi, /syarat-ketentuan).
 *
 * Route ini sengaja didaftarkan dari modul Content, bukan dari routes/web.php.
 * Pola {page} menangkap satu segmen apa pun, sehingga harus terdaftar paling
 * akhir — setelah seluruh route bernama milik modul lain — agar tidak
 * menelan /admin, /mentor, dan /peserta. Modul dimuat setelah routes/web.php,
 * dan Content berada di urutan belakang daftar ModuleServiceProvider::MODULES.
 */

Route::middleware('web')
    ->get('{page}', PageController::class)
    ->where('page', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');
