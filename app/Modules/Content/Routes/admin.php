<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Content\Http\Controllers\Admin\ContactMessageController;
use App\Modules\Content\Http\Controllers\Admin\FaqController;
use App\Modules\Content\Http\Controllers\Admin\PageController;
use App\Modules\Content\Http\Controllers\Admin\PartnerController;
use App\Modules\Content\Http\Controllers\Admin\PostController;
use App\Modules\Content\Http\Controllers\Admin\TaxonomyController;
use App\Modules\Content\Http\Controllers\Admin\TestimonialController;
use Illuminate\Support\Facades\Route;

/*
 * Area admin mengikat parameter berdasarkan id, bukan slug atau kode.
 * Slug dan kode dapat diubah lewat form, sehingga URL admin yang memakai
 * keduanya akan rusak tepat setelah disimpan.
 */

Route::middleware(['web', 'auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('artikel', [PostController::class, 'index'])->name('posts.index');
        Route::get('artikel/baru', [PostController::class, 'create'])->name('posts.create');
        Route::post('artikel', [PostController::class, 'store'])->name('posts.store');
        Route::get('artikel/{post:id}/ubah', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('artikel/{post:id}', [PostController::class, 'update'])->name('posts.update');
        Route::delete('artikel/{post:id}', [PostController::class, 'destroy'])->name('posts.destroy');

        Route::get('taksonomi', [TaxonomyController::class, 'index'])->name('taxonomy.index');
        Route::post('taksonomi/kategori', [TaxonomyController::class, 'storeCategory'])->name('taxonomy.categories.store');
        Route::put('taksonomi/kategori/{category:id}', [TaxonomyController::class, 'updateCategory'])->name('taxonomy.categories.update');
        Route::delete('taksonomi/kategori/{category:id}', [TaxonomyController::class, 'destroyCategory'])->name('taxonomy.categories.destroy');
        Route::post('taksonomi/tag', [TaxonomyController::class, 'storeTag'])->name('taxonomy.tags.store');
        Route::delete('taksonomi/tag/{tag:id}', [TaxonomyController::class, 'destroyTag'])->name('taxonomy.tags.destroy');

        Route::get('testimoni', [TestimonialController::class, 'index'])->name('testimonials.index');
        Route::post('testimoni', [TestimonialController::class, 'store'])->name('testimonials.store');
        Route::put('testimoni/{testimonial:id}', [TestimonialController::class, 'update'])->name('testimonials.update');
        Route::delete('testimoni/{testimonial:id}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');

        Route::get('mitra', [PartnerController::class, 'index'])->name('partners.index');
        Route::post('mitra', [PartnerController::class, 'store'])->name('partners.store');
        Route::put('mitra/{partner:id}', [PartnerController::class, 'update'])->name('partners.update');
        Route::delete('mitra/{partner:id}', [PartnerController::class, 'destroy'])->name('partners.destroy');

        Route::get('faq', [FaqController::class, 'index'])->name('faqs.index');
        Route::post('faq', [FaqController::class, 'store'])->name('faqs.store');
        Route::put('faq/{faq:id}', [FaqController::class, 'update'])->name('faqs.update');
        Route::delete('faq/{faq:id}', [FaqController::class, 'destroy'])->name('faqs.destroy');

        Route::get('halaman', [PageController::class, 'index'])->name('pages.index');
        Route::post('halaman', [PageController::class, 'store'])->name('pages.store');
        Route::put('halaman/{page:id}', [PageController::class, 'update'])->name('pages.update');
        Route::delete('halaman/{page:id}', [PageController::class, 'destroy'])->name('pages.destroy');

        Route::get('pesan', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::put('pesan/{message}', [ContactMessageController::class, 'update'])->name('messages.update');
    });
