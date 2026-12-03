<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\PageController;
use Illuminate\Support\Facades\Route;

/*
 * Galeri pelatihan.
 *
 * WAJIB didaftarkan di atas catch-all `{page}` di bawah. Pola itu
 * menangkap satu segmen apa pun, sehingga `/galeri` yang terdaftar
 * sesudahnya tidak akan pernah tercapai — permintaannya berhenti di
 * PageController dan menjawab 404 sebagai halaman statis yang tidak ada.
 */

Route::middleware('web')->group(function (): void {
    Route::get('galeri', [GalleryController::class, 'index'])->name('gallery.index');
    Route::get('galeri/{album:slug}', [GalleryController::class, 'show'])->name('gallery.show');
});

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
