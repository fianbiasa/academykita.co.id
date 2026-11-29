<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\PrivateFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LocalPrivateFileStorage implements PrivateFileStorage
{
    private const DISK = 'private';

    /**
     * Nama berkas selalu diacak ulang.
     *
     * Nama asli dari pengunggah dapat memuat karakter traversal path, dan
     * untuk berkas seperti "KTP Budi Santoso.jpg" juga membocorkan identitas
     * lewat nama berkas saja.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $name = Str::random(48).'.'.$file->extension();

        $path = $file->storeAs($directory, $name, self::DISK);

        if ($path === false) {
            throw new RuntimeException("Gagal menyimpan berkas ke {$directory}.");
        }

        return $path;
    }

    public function putContents(string $directory, string $filename, string $contents): string
    {
        $path = trim($directory, '/').'/'.basename($filename);

        Storage::disk(self::DISK)->put($path, $contents);

        return $path;
    }

    /**
     * Mengalirkan berkas sebagai respons. Pemanggil WAJIB sudah memeriksa
     * otorisasi — kelas ini tidak tahu siapa yang meminta.
     */
    public function stream(string $path, string $downloadName): StreamedResponse
    {
        return Storage::disk(self::DISK)->response($path, $downloadName, [
            // Berkas pribadi tidak boleh tersimpan di cache bersama.
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '' && $this->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function exists(string $path): bool
    {
        return Storage::disk(self::DISK)->exists($path);
    }
}
