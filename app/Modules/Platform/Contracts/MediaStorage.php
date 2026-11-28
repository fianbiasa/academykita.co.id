<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

use Illuminate\Http\UploadedFile;

/**
 * API publik modul Platform untuk menyimpan berkas media publik.
 *
 * Modul lain bergantung pada antarmuka ini, bukan pada implementasinya.
 */
interface MediaStorage
{
    /**
     * Menyimpan berkas dengan nama teracak, mengembalikan path relatifnya.
     */
    public function store(UploadedFile $file, string $directory): string;

    /**
     * Menyimpan berkas baru lalu menghapus berkas lama.
     */
    public function replace(?string $existingPath, UploadedFile $file, string $directory): string;

    public function delete(?string $path): void;
}
