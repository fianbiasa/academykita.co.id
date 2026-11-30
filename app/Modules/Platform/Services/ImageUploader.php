<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Unggahan gambar publik: thumbnail skema, sampul artikel, logo mitra, foto.
 *
 * Berkas publik disimpan di disk `public`. Berkas pribadi peserta (KTP,
 * ijazah, bukti transfer) TIDAK melalui kelas ini — keduanya memakai disk
 * `private` dan controller bertanda tangan. Lihat dokumentasi/ARSITEKTUR.md §6.
 */
class ImageUploader implements MediaStorage
{
    /**
     * Nama berkas selalu diacak ulang. Nama asli dari pengunggah dapat
     * memuat karakter berbahaya atau membocorkan informasi.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $name = Str::random(40).'.'.$file->extension();

        $path = $file->storeAs($directory, $name, 'public');

        // storeAs() mengembalikan false bila penyimpanan gagal, misalnya disk
        // penuh atau izin direktori salah. Dibiarkan lolos, kolom path akan
        // terisi string kosong dan gambarnya hilang tanpa jejak.
        if ($path === false) {
            throw new RuntimeException("Gagal menyimpan berkas ke direktori {$directory}.");
        }

        return $path;
    }

    /**
     * Mengganti berkas lama dengan yang baru, lalu menghapus yang lama.
     */
    public function replace(?string $existingPath, UploadedFile $file, string $directory): string
    {
        $path = $this->store($file, $directory);

        $this->delete($existingPath);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
