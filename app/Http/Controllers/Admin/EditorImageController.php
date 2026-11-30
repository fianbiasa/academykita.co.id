<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Unggahan gambar dari dalam editor kaya.
 *
 * Melayani enam formulir sekaligus — artikel, halaman statis, pelajaran,
 * kelas, acara, dan skema — sehingga controllernya tinggal di composition
 * root, bukan di salah satu modul yang memakainya.
 *
 * Mengembalikan path relatif beserta ukuran asli gambarnya.
 * AllowlistHtmlSanitizer mengizinkan media relatif justru untuk ini.
 */
class EditorImageController
{
    public function __construct(private readonly MediaStorage $uploader) {}

    public function __invoke(Request $request): JsonResponse
    {
        /*
         * Batasnya disamakan dengan unggahan sampul di formulir yang sama
         * (3 MB, JPG/PNG/WebP). Aturan `image` menolak berkas yang hanya
         * berganti ekstensi: SVG ikut tertolak, dan itu disengaja — SVG
         * adalah dokumen XML yang dapat memuat skrip.
         */
        $request->validate([
            'gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [], ['gambar' => 'gambar']);

        $berkas = $request->file('gambar');

        /*
         * Ukuran asli dibaca sebelum berkasnya dipindahkan; setelah
         * store() berjalan, berkas sementaranya sudah tidak ada di tempat
         * semula. Ukurannya dipasang sebagai atribut width/height pada
         * <img> supaya peramban menyisakan ruang sebelum gambarnya datang
         * — tanpa itu, gambar yang dimuat malas menggeser teks di
         * bawahnya saat selesai dimuat.
         */
        $ukuran = getimagesize($berkas->getRealPath());

        $path = $this->uploader->store($berkas, 'editor');

        $url = Storage::disk('public')->url($path);

        return response()->json([
            /*
             * Hanya bagian path-nya, tanpa skema dan nama domain. Isi
             * editor disimpan apa adanya ke basis data; menuliskan nama
             * domain ke dalamnya membuat seluruh gambar rusak begitu
             * situsnya pindah domain atau disalin ke lingkungan uji.
             */
            'url' => parse_url($url, PHP_URL_PATH) ?: $url,
            'width' => $ukuran === false ? null : $ukuran[0],
            'height' => $ukuran === false ? null : $ukuran[1],
        ]);
    }
}
