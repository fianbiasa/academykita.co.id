<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\GalleryAlbum;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Response;

/**
 * Album galeri pelatihan.
 *
 * Fotonya diurus GalleryPhotoController; di sini hanya wadahnya —
 * judul, tanggal, tempat, dan apakah ia tayang.
 */
class GalleryAlbumController
{
    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(): Response
    {
        return inertia('admin/gallery/index', [
            'albums' => GalleryAlbum::query()
                ->with('scheme:id,name')
                ->withCount('photos')
                ->orderBy('sort_order')
                ->orderByDesc('held_on')
                ->orderByDesc('id')
                ->get()
                ->map(fn (GalleryAlbum $album): array => [
                    'id' => $album->id,
                    'title' => $album->title,
                    'slug' => $album->slug,
                    'description' => $album->description,
                    'heldOn' => $album->held_on?->toDateString(),
                    'location' => $album->location,
                    'trainingSchemeId' => $album->training_scheme_id,
                    'schemeName' => $album->scheme?->name,
                    'isPublished' => $album->is_published,
                    'sortOrder' => $album->sort_order,
                    'photosCount' => $album->photos_count,
                    'coverPath' => $album->photos()->value('path'),
                ])
                ->all(),
            'schemes' => TrainingScheme::orderBy('name')->get(['id', 'name'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $album = GalleryAlbum::create($this->validated($request, null));

        return to_route('admin.gallery.photos.index', $album)
            ->with('success', 'Album dibuat. Lanjutkan dengan mengunggah fotonya.');
    }

    public function update(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $album->update($this->validated($request, $album));

        return back()->with('success', 'Album diperbarui.');
    }

    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        /*
         * Berkasnya dihapus lebih dulu, satu per satu.
         *
         * Kunci asing `gallery_photos` memang cascade, tetapi yang ikut
         * terhapus hanyalah barisnya. Berkas fotonya tetap tinggal di
         * disk tanpa satu pun baris yang menunjuknya — tak terlihat dari
         * layar mana pun, dan hanya bertambah setiap kali album dibuang.
         */
        foreach ($album->photos as $photo) {
            $this->uploader->delete($photo->path);
        }

        $album->delete();

        return to_route('admin.gallery.albums.index')->with('success', 'Album dan seluruh fotonya dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?GalleryAlbum $album): array
    {
        $data = $request->validate([
            'training_scheme_id' => ['nullable', 'exists:training_schemes,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:210'],
            'description' => ['nullable', 'string', 'max:2000'],
            'held_on' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:160'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'training_scheme_id' => 'skema pelatihan',
            'title' => 'judul album',
            'held_on' => 'tanggal pelaksanaan',
            'location' => 'tempat',
            'sort_order' => 'urutan',
        ]);

        // Staf tidak perlu memikirkan slug: dibuatkan dari judulnya bila
        // dikosongkan, dengan akhiran angka bila ternyata sudah terpakai.
        if (! isset($data['slug']) || $data['slug'] === '') {
            $data['slug'] = $this->uniqueSlug($data['title'], $album?->getKey());
        }

        return $data;
    }

    private function uniqueSlug(string $title, ?int $ignoreId): string
    {
        $base = Str::slug($title) ?: 'album';
        $slug = $base;
        $suffix = 2;

        while (
            GalleryAlbum::where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
