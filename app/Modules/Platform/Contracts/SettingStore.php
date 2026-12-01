<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * API publik modul Platform untuk membaca dan menulis pengaturan.
 *
 * Modul lain bergantung pada antarmuka ini, bukan pada model Setting.
 */
interface SettingStore
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    /**
     * Menyimpan nilai yang HARUS terenkripsi.
     *
     * Terpisah dari set() karena enkripsinya tidak boleh bergantung pada
     * keadaan baris yang sudah ada. Baris pengaturan yang baru pertama
     * kali disimpan belum bertanda rahasia, sehingga set() menuliskan
     * nilainya apa adanya — dan sebuah kunci API yang tersimpan polos
     * tidak menunjukkan gejala apa pun sampai seseorang membaca
     * basis datanya.
     */
    public function setSecret(string $key, mixed $value): void;

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array;

    public function flush(): void;

    /**
     * Apakah sebuah rahasia sudah terisi, tanpa membaca nilainya.
     */
    public function hasSecret(string $key): bool;
}
