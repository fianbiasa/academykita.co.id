<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Models\GalleryAlbum;
use App\Modules\Content\Models\GalleryPhoto;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;
use Inertia\Response;

/**
 * Foto di dalam satu album galeri.
 *
 * Unggahannya jamak sejak awal. Dokumentasi sebuah pelatihan datang
 * sebagai puluhan berkas sekaligus dari kamera panitia, dan memaksa staf
 * mengunggahnya satu per satu adalah cara tercepat membuat galeri ini
 * tidak pernah terisi.
 */
class GalleryPhotoController
{
    /**
     * Batas satu kali unggah.
     *
     * Bukan batas jumlah foto dalam album — album boleh berisi berapa
     * pun, cukup diunggah bergelombang. Batasnya ada karena satu
     * permintaan HTTP tetap tunduk pada `post_max_size` dan
     * `max_file_uploads` milik PHP, dan melewatinya menghasilkan
     * permintaan yang sampai di server dalam keadaan kosong tanpa satu
     * pun pesan galat yang menjelaskannya.
     */
    private const MAKSIMAL_SEKALI_UNGGAH = 20;

    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(GalleryAlbum $album): Response
    {
        $album->load('scheme:id,name');

        return inertia('admin/gallery/photos', [
            'album' => [
                'id' => $album->id,
                'title' => $album->title,
                'slug' => $album->slug,
                'heldOn' => $album->held_on?->toDateString(),
                'location' => $album->location,
                'schemeName' => $album->scheme?->name,
                'isPublished' => $album->is_published,
            ],
            'photos' => $album->photos->map(fn (GalleryPhoto $photo): array => [
                'id' => $photo->id,
                'path' => $photo->path,
                'caption' => $photo->caption,
                'sortOrder' => $photo->sort_order,
            ])->all(),
            'maxPerUpload' => self::MAKSIMAL_SEKALI_UNGGAH,
        ]);
    }

    public function store(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'max:'.self::MAKSIMAL_SEKALI_UNGGAH],
            'photos.*' => [File::image()->max(5 * 1024)],
        ], [], [
            'photos' => 'foto',
            'photos.*' => 'foto',
        ]);

        /*
         * Urutan dilanjutkan dari yang terbesar, bukan dihitung dari
         * jumlah foto. Setelah foto di tengah album dihapus, jumlahnya
         * mengecil sementara urutan yang terpakai tidak — menghitung
         * dari jumlah akan menabrakkan foto baru ke urutan yang sudah
         * dipakai, dan keduanya lalu tampil berselang-seling.
         */
        $urutan = (int) $album->photos()->max('sort_order');

        foreach ($request->file('photos') as $berkas) {
            /** @var UploadedFile $berkas */
            $album->photos()->create([
                'path' => $this->uploader->store($berkas, 'galeri'),
                'sort_order' => ++$urutan,
            ]);
        }

        $jumlah = count($request->file('photos'));

        return back()->with('success', "{$jumlah} foto ditambahkan ke album.");
    }

    public function update(Request $request, GalleryAlbum $album, GalleryPhoto $photo): RedirectResponse
    {
        $this->pastikanMilikAlbum($album, $photo);

        $photo->update($request->validate([
            'caption' => ['nullable', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'caption' => 'keterangan',
            'sort_order' => 'urutan',
        ]));

        return back()->with('success', 'Foto diperbarui.');
    }

    public function destroy(GalleryAlbum $album, GalleryPhoto $photo): RedirectResponse
    {
        $this->pastikanMilikAlbum($album, $photo);

        $this->uploader->delete($photo->path);
        $photo->delete();

        return back()->with('success', 'Foto dihapus.');
    }

    /**
     * Foto yang disebut URL harus benar-benar milik album yang disebut
     * URL. Tanpa pemeriksaan ini, id foto album mana pun dapat
     * ditempelkan ke alamat album lain dan terhapus dari sana.
     */
    private function pastikanMilikAlbum(GalleryAlbum $album, GalleryPhoto $photo): void
    {
        abort_unless($photo->gallery_album_id === $album->getKey(), 404);
    }
}
