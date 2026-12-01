<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Concerns\CountsBatchSeats;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Partner;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\Testimonial;
use App\Modules\Platform\Support\PageMeta;
use App\Modules\Scheduling\Models\Batch;
use App\Support\HargaMulaiSkema;
use App\Support\KontenHalaman;
use App\Support\TautanVideo;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda memadukan data dari Catalog, Scheduling, dan Content.
 *
 * Controller yang menjangkau lebih dari satu modul tinggal di composition
 * root ini, bukan di dalam salah satu modul — agar tidak ada modul yang
 * menjadi bergantung pada modul lain hanya demi kebutuhan tampilan.
 * Lihat dokumentasi/ARSITEKTUR.md §3.
 */
class HomeController
{
    use CountsBatchSeats;

    public function __construct(
        private readonly HargaMulaiSkema $hargaMulai,
        private readonly KontenHalaman $konten,
    ) {}

    public function __invoke(): Response
    {
        return inertia('public/home', [
            'seo' => PageMeta::make(schema: [
                '@context' => 'https://schema.org',
                '@type' => 'EducationalOrganization',
                'name' => setting('company.legal_name'),
                'alternateName' => setting('company.short_name'),
                'description' => setting('seo.description'),
                'url' => route('home'),
                'email' => setting('contact.email'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => setting('contact.address'),
                    'addressCountry' => 'ID',
                ],
                'taxID' => setting('company.npwp'),
            ]),
            /*
             * Kode bahasa masuk ke kunci cache. Tanpa itu, nama bidang
             * yang pertama kali mengisi cache akan disajikan kepada semua
             * orang selama satu jam — termasuk kepada pembaca yang
             * memilih bahasa satunya.
             */
            /*
             * Teks beranda datang dari pengaturan, bukan dari kamus.
             * Kolom yang belum diisi jatuh kembali ke kamus, jadi
             * halaman ini tidak pernah dapat kosong — lihat
             * App\Support\KontenHalaman.
             */
            'konten' => fn (): array => $this->konten->nilai('beranda'),
            'fields' => fn () => Cache::remember(
                'home.fields.'.app()->getLocale(),
                now()->addHour(),
                fn () => TrainingField::published()
                    ->withCount(['schemes' => fn ($q) => $q->where('is_published', true)])
                    ->get()
                    ->map(fn (TrainingField $field): array => [
                        'name' => $field->localizedName(),
                        'slug' => $field->slug,
                        'description' => $field->description,
                        'icon' => $field->icon,
                        'schemesCount' => $field->schemes_count,
                    ])
                    ->all(),
            ),
            'featuredSchemes' => Inertia::defer(function (): array {
                $skema = TrainingScheme::published()
                    ->featured()
                    ->with(['field:id,name,slug', 'certificationBody:id,name,name_en'])
                    ->orderBy('sort_order')
                    ->limit(6)
                    ->get();

                /*
                 * Harga mulai dibaca sekali untuk seluruh kartu, bukan
                 * per kartu di dalam perulangan — enam kartu berarti
                 * enam kueri untuk satu pembukaan beranda.
                 */
                $ids = [];

                foreach ($skema as $satu) {
                    $ids[] = (int) $satu->id;
                }

                $harga = $this->hargaMulai->untuk($ids);

                return $skema
                    ->map(fn (TrainingScheme $satu): array => $this->schemeCard(
                        $satu,
                        $harga[(int) $satu->id] ?? null,
                    ))
                    ->all();
            }, 'utama'),
            'upcomingBatches' => Inertia::defer(fn () => $this->withSeatsTaken(Batch::publiclyVisible())
                ->upcoming()
                ->with('scheme:id,name,slug')
                ->limit(4)
                ->get()
                ->map($this->batchCard(...))
                ->all(), 'utama'),
            'testimonials' => Inertia::defer(fn () => Testimonial::published()
                ->limit(6)
                ->get(['slug', 'name', 'job_title', 'company_name', 'content', 'video_url', 'rating', 'photo_path'])
                ->map(fn (Testimonial $t): array => [
                    'slug' => $t->slug,
                    'name' => $t->name,
                    'job_title' => $t->job_title,
                    'company_name' => $t->company_name,
                    'content' => $t->content,
                    'rating' => $t->rating,
                    'photo_path' => $t->photo_path,
                    // Hanya penandanya, bukan tautannya: beranda cukup
                    // menampilkan lencana "ada video", dan alamat
                    // sematannya dibangun di halaman detailnya sendiri.
                    'has_video' => TautanVideo::dikenali($t->video_url),
                ])
                ->values()
                ->all(), 'pendukung'),
            'partners' => Inertia::defer(fn () => Partner::published()
                ->get(['name', 'type', 'logo_path', 'website'])
                ->all(), 'pendukung'),
            'latestPosts' => Inertia::defer(fn () => Post::live()
                ->with('category:id,name,slug')
                ->latest('published_at')
                ->limit(3)
                ->get()
                ->map(fn (Post $post): array => [
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'excerpt' => $post->excerpt,
                    'coverPath' => $post->cover_path,
                    'isVideo' => $post->type->isVideo(),
                    'publishedAt' => $post->published_at?->toDateString(),
                    'readingMinutes' => $post->reading_minutes,
                    'category' => $post->category?->only(['name', 'slug']),
                ])
                ->all(), 'pendukung'),
            'stats' => fn () => Cache::remember('home.stats', now()->addHour(), fn (): array => [
                'schemes' => TrainingScheme::published()->count(),
                'fields' => TrainingField::published()->count(),
                'openBatches' => Batch::publiclyVisible()->upcoming()->count(),
            ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function schemeCard(TrainingScheme $scheme, ?int $hargaMulai): array
    {
        return [
            'code' => $scheme->code,
            'name' => $scheme->localizedName(),
            'nameEn' => $scheme->alternateName(),
            'slug' => $scheme->slug,
            'summary' => $scheme->localizedSummary(),
            'thumbnailPath' => $scheme->thumbnail_path,
            'durationDays' => $scheme->duration_days,
            'certificationBody' => $scheme->certificationBody?->localizedName(),
            'startingPrice' => $hargaMulai,
            'field' => $scheme->field === null ? null : [
                'name' => $scheme->field->localizedName(),
                'slug' => $scheme->field->slug,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function batchCard(Batch $batch): array
    {
        return [
            'code' => $batch->code,
            'schemeName' => $batch->scheme->localizedName(),
            'schemeSlug' => $batch->scheme->slug,
            'startDate' => $batch->start_date->toDateString(),
            'endDate' => $batch->end_date->toDateString(),
            'locationName' => $batch->location_name,
            'deliveryMode' => $batch->delivery_mode->label(),
            'price' => $batch->effectivePrice(),
            'seatsLeft' => $batch->seatsLeft(),
            'quota' => $batch->quota,
            'acceptsRegistration' => $batch->acceptsRegistration(),
        ];
    }
}
