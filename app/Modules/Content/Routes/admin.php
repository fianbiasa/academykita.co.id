<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Content\Http\Controllers\Admin\ContactMessageController;
use App\Modules\Content\Http\Controllers\Admin\PostController;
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

        Route::get('pesan', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::put('pesan/{message}', [ContactMessageController::class, 'update'])->name('messages.update');
    });
