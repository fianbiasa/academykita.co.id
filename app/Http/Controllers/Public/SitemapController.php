<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\GalleryAlbum;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Event\Models\Event;
use App\Modules\Learning\Models\Course;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Peta situs dinamis. Hanya memuat konten yang benar-benar tayang —
 * skema belum terbit, batch privat, dan artikel draf tidak pernah masuk.
 */
class SitemapController
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), fn (): string => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function build(): string
    {
        /** @var list<array{loc: string, lastmod: ?Carbon, priority: string, changefreq: string}> $urls */
        $urls = [];

        foreach ([
            ['home', '1.0', 'daily'],
            ['about', '0.7', 'monthly'],
            ['schemes.index', '0.9', 'weekly'],
            ['batches.index', '0.9', 'daily'],
            ['blog.index', '0.8', 'daily'],
            ['mentors.index', '0.6', 'monthly'],
            ['partners.index', '0.6', 'monthly'],
            ['gallery.index', '0.6', 'weekly'],
            ['corporate.index', '0.8', 'monthly'],
            ['contact.index', '0.6', 'monthly'],
            ['faq', '0.5', 'monthly'],
            ['courses.index', '0.8', 'weekly'],
            ['events.index', '0.7', 'weekly'],
            // Hanya formulirnya. Halaman hasil memuat nama pemegang
            // sertifikat dan sudah ditandai noindex.
            ['certificates.verify.form', '0.5', 'monthly'],
        ] as [$name, $priority, $frequency]) {
            $urls[] = [
                'loc' => route($name),
                'lastmod' => null,
                'priority' => $priority,
                'changefreq' => $frequency,
            ];
        }

        foreach (TrainingField::published()->get() as $field) {
            $urls[] = [
                'loc' => route('schemes.index', ['bidang' => $field->slug]),
                'lastmod' => $field->updated_at,
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        foreach (Course::published()->get() as $course) {
            $urls[] = [
                'loc' => route('courses.show', $course->slug),
                'lastmod' => $course->updated_at,
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        foreach (TrainingScheme::published()->get() as $scheme) {
            $urls[] = [
                'loc' => route('schemes.show', $scheme->slug),
                'lastmod' => $scheme->updated_at,
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        foreach (Batch::publiclyVisible()->upcoming()->get() as $batch) {
            $urls[] = [
                'loc' => route('batches.show', $batch->code),
                'lastmod' => $batch->updated_at,
                'priority' => '0.7',
                'changefreq' => 'daily',
            ];
        }

        /*
         * Acara yang sudah lewat ikut didaftarkan. Arsipnya tetap punya
         * nilai pencarian — orang mencari "seminar K3 Yogyakarta" dan
         * menemukan rekam jejak KITA, bukan halaman kosong.
         */
        foreach (Event::publiclyVisible()->get() as $event) {
            $urls[] = [
                'loc' => route('events.show', $event->slug),
                'lastmod' => $event->updated_at,
                'priority' => $event->ends_at->isFuture() ? '0.7' : '0.4',
                'changefreq' => $event->ends_at->isFuture() ? 'daily' : 'yearly',
            ];
        }

        foreach (Post::live()->get() as $post) {
            $urls[] = [
                'loc' => route('blog.show', $post->slug),
                'lastmod' => $post->updated_at,
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ];
        }

        /*
         * Scope `published()` yang sama dengan halaman publiknya —
         * album draf maupun album yang belum berfoto karena itu tidak
         * pernah masuk sitemap. Menyalin syaratnya ke sini akan membuat
         * keduanya berbeda pendapat begitu salah satu diubah, dan mesin
         * pencari diantar ke halaman yang menjawab 404.
         */
        foreach (GalleryAlbum::published()->get() as $album) {
            $urls[] = [
                'loc' => route('gallery.show', $album->slug),
                'lastmod' => $album->updated_at,
                'priority' => '0.5',
                'changefreq' => 'monthly',
            ];
        }

        foreach (Page::published()->get() as $page) {
            $urls[] = [
                'loc' => route('pages.show', $page->slug),
                'lastmod' => $page->updated_at,
                'priority' => '0.3',
                'changefreq' => 'yearly',
            ];
        }

        $body = collect($urls)
            ->map(fn (array $url): string => sprintf(
                "    <url>\n        <loc>%s</loc>\n%s        <changefreq>%s</changefreq>\n        <priority>%s</priority>\n    </url>",
                htmlspecialchars($url['loc'], ENT_XML1),
                $url['lastmod'] ? sprintf("        <lastmod>%s</lastmod>\n", $url['lastmod']->toAtomString()) : '',
                $url['changefreq'],
                $url['priority'],
            ))
            ->implode("\n");

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            .$body
            ."\n</urlset>\n";
    }
}
