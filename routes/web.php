<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\BatchController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\CorporateController;
use App\Http\Controllers\Public\CourseController;
use App\Http\Controllers\Public\FaqController;
use App\Http\Controllers\Public\FeedController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\MentorController;
use App\Http\Controllers\Public\PartnerController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\TrainingSchemeController;
use App\Modules\Shared\Http\Controllers\DashboardRedirectController;
use Illuminate\Support\Facades\Route;

/*
 * Halaman publik. Controller-nya berada di composition root
 * (app/Http/Controllers/Public) karena sebagian besar memadukan data dari
 * beberapa modul sekaligus; menaruhnya di dalam modul akan memaksa modul
 * saling bergantung hanya demi kebutuhan tampilan.
 *
 * Route area kerja (admin, mentor, peserta) dimuat oleh modul
 * masing-masing. Lihat docs/ARSITEKTUR.md §4.
 */

Route::get('/', HomeController::class)->name('home');
Route::get('tentang-kami', AboutController::class)->name('about');

Route::get('pelatihan', [TrainingSchemeController::class, 'index'])->name('schemes.index');
Route::get('pelatihan/{scheme}', [TrainingSchemeController::class, 'show'])->name('schemes.show');

Route::get('kelas', [CourseController::class, 'index'])->name('courses.index');
Route::get('kelas/{course}', [CourseController::class, 'show'])->name('courses.show');
Route::get('kelas/{course}/pratinjau/{lesson}', [CourseController::class, 'preview'])
    ->name('courses.preview');

Route::get('jadwal', [BatchController::class, 'index'])->name('batches.index');
Route::get('jadwal/{batch}', [BatchController::class, 'show'])->name('batches.show');

Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('blog/feed', FeedController::class)->name('blog.feed');
Route::get('blog/{post}', [BlogController::class, 'show'])->name('blog.show');

// URL publik memakai 'pengajar' karena '/mentor' sudah dipakai area kerja
// mentor di modul Shared. Dua route dengan URI sama akan saling menimpa
// tanpa peringatan — yang terdaftar belakangan menang.
Route::get('pengajar', [MentorController::class, 'index'])->name('mentors.index');
Route::get('pengajar/{mentor}', [MentorController::class, 'show'])->name('mentors.show');
Route::get('mitra', PartnerController::class)->name('partners.index');
Route::get('faq', FaqController::class)->name('faq');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('pelatihan-perusahaan', [CorporateController::class, 'index'])->name('corporate.index');
Route::post('pelatihan-perusahaan', [CorporateController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('corporate.store');

Route::get('kontak', [ContactController::class, 'index'])->name('contact.index');
Route::post('kontak', [ContactController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('contact.store');

Route::middleware(['auth', 'verified'])
    ->get('dashboard', DashboardRedirectController::class)
    ->name('dashboard');

require __DIR__.'/settings.php';
