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

if (! function_exists('cari_like')) {
    /**
     * Pola LIKE untuk kata kunci yang diketik pengguna.
     *
     * Tanda `%` DIBUANG, bukan dilolosi dengan garis miring terbalik.
     * Pelolosan itu hanya bekerja di MySQL/MariaDB, yang memang punya
     * karakter pelolos bawaan untuk LIKE; SQLite tidak punya, dan tanpa
     * klausa `ESCAPE` eksplisit ia memperlakukan `\%` sebagai garis miring
     * terbalik diikuti wildcard. Akibatnya pencarian berperilaku BEDA
     * antara pengembangan dan produksi — diperiksa langsung, bukan
     * disimpulkan: `\%50` mencocokkan 0 baris di SQLite dan 1 di MariaDB.
     *
     * Membuangnya memberi hasil yang sama di kedua mesin. Yang hilang
     * hanyalah kemampuan mencari tanda persen secara harfiah, yang bukan
     * kata kunci bermakna untuk nama skema, nomor pendaftaran, atau email.
     *
     * Garis bawah sengaja DIBIARKAN. Ia hanya mencocokkan satu karakter,
     * sehingga `%budi_s%` tetap menemukan `budi_santoso@…` — membuangnya
     * justru merusak pencarian alamat email.
     */
    function cari_like(string $keyword): string
    {
        return '%'.cari_bersih($keyword).'%';
    }
}

if (! function_exists('cari_bersih')) {
    /**
     * Kata kunci setelah wildcard `%` dibuang.
     *
     * Dipisah dari cari_like() karena pemanggil kadang perlu tahu bahwa
     * TIDAK ADA LAGI yang tersisa untuk dicari. Kata kunci berisi "%"
     * saja menyusut menjadi kosong, dan pola '%%' mencocokkan seluruh
     * tabel — persis kebalikan dari yang dimaksud orang yang mengetiknya.
     */
    function cari_bersih(string $keyword): string
    {
        return trim(str_replace('%', '', trim($keyword)));
    }
}

if (! function_exists('media_url')) {
    /**
     * Alamat berkas unggahan publik.
     *
     * Awalannya tidak boleh ditulis keras. `/storage` bertabrakan dengan
     * direktori `storage/` milik Laravel di akar proyek, dan sebagian
     * hosting menolaknya di tingkat server — satu-satunya jalan keluar
     * adalah mengganti awalannya, yang mustahil bila awalan itu tersebar
     * di dua puluh berkas.
     */
    function media_url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return rtrim((string) config('filesystems.disks.public.url'), '/').'/'.ltrim($path, '/');
    }
}
