<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\GalleryAlbum;
use App\Modules\Content\Models\GalleryPhoto;
use App\Modules\Platform\Support\PageMeta;
use Inertia\Response;

/**
 * Galeri pelatihan yang dilihat pengunjung.
 *
 * Hanya album terbit yang berisi foto. Penyaringan itu ada di scope
 * `published()` milik modelnya, bukan di sini, agar halaman publik dan
 * sitemap tidak pernah berbeda pendapat tentang apa yang tayang.
 */
class GalleryController
{
    public function index(): Response
    {
        $albums = GalleryAlbum::published()
            ->with(['scheme:id,name', 'photos'])
            ->withCount('photos')
            ->get();

        return inertia('public/gallery/index', [
            'seo' => PageMeta::make(
                title: __('ui.seo.gallery.title'),
                description: __('ui.seo.gallery.description', ['company' => setting('company.short_name')]),
                breadcrumbs: [__('ui.nav.gallery') => route('gallery.index')],
            ),
            'albums' => $albums
                ->map(fn (GalleryAlbum $album): array => [
                    'title' => $album->title,
                    'slug' => $album->slug,
                    'description' => $album->description,
                    'heldOn' => $album->held_on?->toDateString(),
                    'location' => $album->location,
                    'schemeName' => $album->scheme?->name,
                    'photosCount' => $album->photos_count,
                    'coverPath' => $album->coverPath(),
                ])
                ->all(),
        ]);
    }

    public function show(GalleryAlbum $album): Response
    {
        /*
         * Album draf dan album kosong menjawab 404, bukan menampilkan
         * halaman kosong. Yang belum diterbitkan belum ada bagi
         * pengunjung, dan alamat yang ditebak tidak boleh menjadi cara
         * melihatnya lebih awal.
         */
        abort_unless($album->is_published, 404);

        $album->load(['scheme:id,name', 'photos']);

        abort_if($album->photos->isEmpty(), 404);

        return inertia('public/gallery/show', [
            'seo' => PageMeta::make(
                title: $album->title,
                description: $album->description,
                image: $album->coverPath(),
                type: 'article',
                url: route('gallery.show', $album->slug),
                breadcrumbs: [
                    __('ui.nav.gallery') => route('gallery.index'),
                    $album->title => route('gallery.show', $album->slug),
                ],
            ),
            'album' => [
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description,
                'heldOn' => $album->held_on?->toDateString(),
                'location' => $album->location,
                'schemeName' => $album->scheme?->name,
            ],
            'photos' => $album->photos->map(fn (GalleryPhoto $photo): array => [
                'id' => $photo->id,
                'path' => $photo->path,
                'caption' => $photo->caption,
            ])->all(),
        ]);
    }
}
