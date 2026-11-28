<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Platform\Contracts\SettingStore;

if (! function_exists('setting')) {
    /**
     * Baca sebuah pengaturan sistem.
     *
     * Tanpa argumen, mengembalikan implementasi SettingStore agar bisa dipakai
     * untuk menulis: setting()->set('company.name', 'KITA').
     */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        $store = app(SettingStore::class);

        return $key === null ? $store : $store->get($key, $default);
    }
}
