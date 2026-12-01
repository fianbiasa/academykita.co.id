<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Platform\Http\Controllers\Admin\ActivityLogController;
use App\Modules\Platform\Http\Controllers\Admin\IntegrationController;
use App\Modules\Platform\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

/*
 * Pengaturan sistem dan integrasi hanya untuk Owner: isinya memuat kunci
 * API yang dapat memakai kuota dan mengirim atas nama lembaga.
 */
Route::middleware(['web', 'auth', 'verified', 'role:owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        /*
         * Jejak audit khusus Owner: isinya antara lain mencatat tindakan
         * staf sendiri, dan yang diawasi tidak boleh memegang catatannya.
         */
        Route::get('jejak-audit', [ActivityLogController::class, 'index'])->name('audit.index');

        Route::get('pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');

        Route::get('integrasi', [IntegrationController::class, 'index'])->name('integrations.index');
        Route::put('integrasi', [IntegrationController::class, 'update'])->name('integrations.update');
        Route::post('integrasi/uji', [IntegrationController::class, 'test'])->name('integrations.test');
        Route::post('integrasi/uji-whatsapp', [IntegrationController::class, 'testWhatsApp'])->name('integrations.test-whatsapp');
        Route::post('integrasi/webhook-email', [IntegrationController::class, 'registerWebhook'])
            ->name('integrations.webhook.register');
        Route::delete('integrasi/webhook-email', [IntegrationController::class, 'unregisterWebhook'])
            ->name('integrations.webhook.unregister');
    });
