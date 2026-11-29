<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyimpanan berkas pribadi: pindaian KTP, ijazah, pas foto, bukti transfer.
 *
 * Berbeda dari MediaStorage, berkas di sini TIDAK pernah dapat diakses lewat
 * URL publik. Satu-satunya jalan keluar adalah stream() di belakang Policy.
 */
interface PrivateFileStorage
{
    public function store(UploadedFile $file, string $directory): string;

    /**
     * Menyimpan berkas yang dibuat server sendiri — PDF sertifikat,
     * misalnya — bukan yang diunggah seseorang. Nama berkasnya ditentukan
     * pemanggil dan menimpa berkas lama dengan nama sama, sehingga
     * pembuatan ulang tidak meninggalkan sampah.
     */
    public function putContents(string $directory, string $filename, string $contents): string;

    public function stream(string $path, string $downloadName): StreamedResponse;

    public function delete(?string $path): void;

    public function exists(string $path): bool;
}
