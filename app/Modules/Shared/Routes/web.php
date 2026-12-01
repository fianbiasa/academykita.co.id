<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Modules\Shared\Http\Controllers\Auth\KodeWhatsAppController;
use App\Modules\Shared\Http\Controllers\Auth\MasukWhatsAppController;
use Illuminate\Support\Facades\Route;

/*
 * Dashboard admin dan mentor. Dashboard peserta didaftarkan modul Enrollment
 * karena isinya memang berpusat pada pendaftaran — Shared tidak boleh
 * bergantung pada modul domain.
 */

Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
    Route::middleware('role:owner,staff')
        ->get('admin', DashboardController::class)
        ->name('admin.dashboard');

    /*
     * Perusahaan klien. Controller-nya di composition root karena memadukan
     * Corporate dan Enrollment; rutenya ikut di sini agar tidak menitip di
     * modul yang tidak memilikinya.
     */
    Route::middleware('role:owner,staff')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('perusahaan', [CompanyController::class, 'index'])->name('companies.index');
            Route::post('perusahaan', [CompanyController::class, 'store'])->name('companies.store');
            Route::put('perusahaan/{company:id}', [CompanyController::class, 'update'])->name('companies.update');
            Route::delete('perusahaan/{company:id}', [CompanyController::class, 'destroy'])->name('companies.destroy');
        });

});

/*
 * Kode masuk lewat WhatsApp: pilihan kedua di layar dua faktor.
 *
 * Tanpa `auth` — yang membukanya justru orang yang BELUM masuk, baru
 * lolos pemeriksaan sandi. Penantangnya dikenali dari `login.id` milik
 * Fortify di sesi, bukan dari masukan permintaan.
 *
 * Dibatasi laju dengan pembatas `two-factor` yang sama seperti
 * percobaan kode authenticator: lima per menit per penantang.
 */
Route::middleware(['web', 'throttle:two-factor'])->group(function (): void {
    Route::post('two-factor-whatsapp', [KodeWhatsAppController::class, 'kirim'])
        ->name('two-factor.whatsapp.send');
    Route::post('two-factor-whatsapp/verifikasi', [KodeWhatsAppController::class, 'verifikasi'])
        ->name('two-factor.whatsapp.verify');
});

/*
 * Masuk dengan kode WhatsApp, tanpa kata sandi — khusus peserta.
 *
 * Lajunya dibatasi ketat karena dua alasan berbeda. Mengirim kode
 * memicu pesan WhatsApp sungguhan atas permintaan siapa pun dari
 * internet; mencoba kode adalah tebakan enam digit terhadap sebuah akun.
 * Pembatas `two-factor` yang sama dipakai untuk percobaan kodenya,
 * sedangkan pengirimannya dibatasi lebih rapat lagi per alamat.
 */
Route::middleware('web')->group(function (): void {
    Route::get('masuk-whatsapp', [MasukWhatsAppController::class, 'form'])
        ->name('masuk.whatsapp');

    Route::post('masuk-whatsapp', [MasukWhatsAppController::class, 'kirim'])
        ->middleware('throttle:3,1')
        ->name('masuk.whatsapp.send');

    Route::post('masuk-whatsapp/kode', [MasukWhatsAppController::class, 'masuk'])
        ->middleware('throttle:two-factor')
        ->name('masuk.whatsapp.verify');
});
