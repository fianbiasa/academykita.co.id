<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\MediaStorage;
use GdImage;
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
     * Lebar terbesar yang disimpan.
     *
     * Diambil dari petunjuk terbesar yang dipajang halaman admin (galeri,
     * 1600 × 1067). Tidak ada satu pun layar yang menampilkan gambar lebih
     * lebar dari itu, sehingga piksel di atasnya hanya menambah berat
     * unduhan pengunjung tanpa menambah apa pun yang terlihat. Gambar yang
     * sudah lebih sempit dibiarkan apa adanya — memperbesar hanya
     * mengaburkannya.
     */
    private const MAKSIMAL_LEBAR = 1600;

    private const KUALITAS_WEBP = 82;

    /**
     * Pagar memori sebelum gambar didekode.
     *
     * GD memuat gambar sebagai truecolor, empat bita per piksel, dan
     * pemutaran EXIF membuat salinan kedua seukuran itu. Dua puluh juta
     * piksel berarti puncak sekitar 160 MB — masih di bawah memory_limit
     * 256M pool produksi. Melewatinya, PHP mati dengan galat fatal yang
     * tidak dapat ditangkap Laravel, dan staf hanya melihat 500 kosong.
     * Gambar sebesar itu disimpan apa adanya, bukan dijatuhkan.
     */
    private const MAKSIMAL_PIKSEL = 20_000_000;

    /**
     * Nama berkas selalu diacak ulang. Nama asli dari pengunggah dapat
     * memuat karakter berbahaya atau membocorkan informasi.
     *
     * Gambar raster dikecilkan dan ditulis ulang sebagai WebP. Berkas asli
     * dari kamera panitia kerap 4 sampai 5 MB untuk satu foto; disimpan apa
     * adanya, ia dikirim utuh ke setiap pengunjung halaman galeri. Menulis
     * ulangnya juga membuang seluruh metadata EXIF — termasuk koordinat GPS
     * yang disematkan ponsel, yang kalau dibiarkan ikut terbit bersama
     * fotonya.
     *
     * Yang tidak dapat dibaca GD disimpan apa adanya. Kegagalan mengolah
     * tidak boleh berubah menjadi kegagalan mengunggah.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $webp = $this->jadikanWebp($file);

        if ($webp !== null) {
            return $this->tulis($directory, 'webp', $webp);
        }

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
     * Menulis isi yang sudah jadi ke disk publik dengan nama teracak.
     */
    private function tulis(string $directory, string $ekstensi, string $isi): string
    {
        $path = $directory.'/'.Str::random(40).'.'.$ekstensi;

        if (! Storage::disk('public')->put($path, $isi)) {
            throw new RuntimeException("Gagal menyimpan berkas ke direktori {$directory}.");
        }

        return $path;
    }

    /**
     * Isi WebP dari sebuah unggahan, atau null bila tidak dapat diolah.
     */
    private function jadikanWebp(UploadedFile $file): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $berkas = $file->getRealPath();

        if ($berkas === false) {
            return null;
        }

        $ukuran = @getimagesize($berkas);

        if ($ukuran === false || $ukuran[0] < 1 || $ukuran[1] < 1) {
            return null;
        }

        if ($ukuran[0] * $ukuran[1] > self::MAKSIMAL_PIKSEL) {
            return null;
        }

        $isi = @file_get_contents($berkas);

        if ($isi === false) {
            return null;
        }

        $gambar = @imagecreatefromstring($isi);

        if ($gambar === false) {
            return null;
        }

        /*
         * Tidak ada imagedestroy() di sepanjang berkas ini, dan itu
         * disengaja. Sejak PHP 8.0 GdImage adalah objek biasa yang
         * dilepas saat rujukan terakhirnya hilang; imagedestroy() tidak
         * berefek apa pun, dan sejak PHP 8.5 memanggilnya menghasilkan
         * peringatan deprecated pada setiap gambar yang diolah. CLI
         * server sudah 8.5 sementara pool web-nya masih 8.4, jadi
         * pemanggilannya tidak tampak di permintaan web dan hanya
         * membanjiri log perintah terjadwal.
         */
        imagepalettetotruecolor($gambar);

        $gambar = $this->tegakkan($gambar, $berkas, $ukuran[2]);
        $gambar = $this->kecilkan($gambar);

        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);

        ob_start();

        try {
            $berhasil = imagewebp($gambar, null, self::KUALITAS_WEBP);
        } finally {
            $keluaran = (string) ob_get_clean();
        }

        return $berhasil && $keluaran !== '' ? $keluaran : null;
    }

    /**
     * Memutar gambar sesuai tanda orientasi EXIF.
     *
     * Ponsel menyimpan foto potret sebagai bingkai lanskap ditambah tanda
     * "putar saat menampilkan". Menulis ulangnya tanpa menuruti tanda itu —
     * dan tanda itu ikut terbuang bersama metadata lainnya — membuat setiap
     * foto potret tayang miring sembilan puluh derajat.
     */
    private function tegakkan(GdImage $gambar, string $berkas, int $tipe): GdImage
    {
        if ($tipe !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $gambar;
        }

        $exif = @exif_read_data($berkas);

        $derajat = match ((int) ($exif['Orientation'] ?? 0)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($derajat === 0) {
            return $gambar;
        }

        $diputar = imagerotate($gambar, $derajat, 0);

        if ($diputar === false) {
            return $gambar;
        }

        return $diputar;
    }

    /**
     * Mengecilkan gambar yang lebih lebar dari batas, menjaga rasionya.
     */
    private function kecilkan(GdImage $gambar): GdImage
    {
        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);

        if ($lebar <= self::MAKSIMAL_LEBAR) {
            return $gambar;
        }

        $tinggiBaru = max(1, (int) round($tinggi * self::MAKSIMAL_LEBAR / $lebar));

        $kecil = imagescale($gambar, self::MAKSIMAL_LEBAR, $tinggiBaru);

        if ($kecil === false) {
            return $gambar;
        }

        return $kecil;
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
