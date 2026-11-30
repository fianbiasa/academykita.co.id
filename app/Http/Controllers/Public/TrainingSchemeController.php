<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Concerns\CountsBatchSeats;
use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Faq;
use App\Modules\Content\Models\Testimonial;
use App\Modules\Platform\Support\PageMeta;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\Request;
use Inertia\Response;

class TrainingSchemeController
{
    use CountsBatchSeats;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'bidang' => ['nullable', 'string', 'max:160'],
            'metode' => ['nullable', 'in:offline,online,hybrid'],
            'lembaga' => ['nullable', 'string', 'max:60'],
            'cari' => ['nullable', 'string', 'max:100'],
            'urut' => ['nullable', 'in:nama,harga,terbaru'],
        ]);

        // Jumlah batch dihitung lewat agregat terpisah, bukan withCount.
        // Relasi batches() pada TrainingScheme akan memaksa Catalog mengimpor
        // Scheduling, sementara Scheduling sudah bergantung pada Catalog —
        // dependensi melingkar yang tidak boleh terjadi.
        $openBatchCounts = Batch::query()
            ->whereNull('company_id')
            ->where('status', BatchStatus::Open->value)
            ->where('start_date', '>=', today())
            ->selectRaw('training_scheme_id, count(*) as total')
            ->groupBy('training_scheme_id')
            ->pluck('total', 'training_scheme_id');

        $schemes = TrainingScheme::published()
            ->with(['field:id,name,name_en,slug', 'certificationBody:id,name,name_en,slug'])
            ->when($filters['bidang'] ?? null, fn ($q, $slug) => $q->whereHas(
                'field',
                fn ($f) => $f->where('slug', $slug),
            ))
            ->when($filters['metode'] ?? null, fn ($q, $mode) => $q->whereJsonContains('delivery_modes', $mode))
            ->when($filters['lembaga'] ?? null, fn ($q, $slug) => $q->whereHas(
                'certificationBody',
                fn ($b) => $b->where('slug', $slug),
            ))
            ->when($filters['cari'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', cari_like($term))
                    ->orWhere('name_en', 'like', cari_like($term))
                    ->orWhere('code', 'like', cari_like($term)),
            ))
            ->when(
                ($filters['urut'] ?? null) === 'harga',
                fn ($q) => $q->orderBy('base_price'),
                fn ($q) => match ($filters['urut'] ?? null) {
                    'nama' => $q->orderBy('name'),
                    'terbaru' => $q->latest(),
                    default => $q->orderBy('sort_order')->orderBy('name'),
                },
            )
            ->paginate(12)
            ->withQueryString()
            ->through(fn (TrainingScheme $scheme): array => [
                'code' => $scheme->code,
                'name' => $scheme->localizedName(),
                'nameEn' => $scheme->alternateName(),
                'slug' => $scheme->slug,
                'summary' => $scheme->localizedSummary(),
                'thumbnailPath' => $scheme->thumbnail_path,
                'durationDays' => $scheme->duration_days,
                'certificationBody' => $scheme->certificationBody?->localizedName(),
                'basePrice' => $scheme->base_price,
                'openBatchesCount' => $openBatchCounts[$scheme->id] ?? 0,
                'field' => $this->fieldPayload($scheme->field),
            ]);

        return inertia('public/schemes/index', [
            'seo' => PageMeta::make(
                title: __('ui.seo.schemes.title'),
                description: __('ui.seo.schemes.description'),
                breadcrumbs: [__('ui.nav.schemes') => route('schemes.index')],
            ),
            'schemes' => $schemes,
            'fields' => TrainingField::published()
                ->get(['name', 'name_en', 'slug'])
                ->map(fn (TrainingField $field): array => $this->fieldPayload($field))
                ->all(),
            /*
             * Pilihan penyaring datang dari basis data, bukan daftar keras
             * di komponennya. Lembaga yang ditambahkan staf lewat panel
             * admin harus langsung dapat dipakai menyaring — kalau tidak,
             * skemanya terbit tetapi tidak pernah muncul di penyaring.
             */
            'bodies' => CertificationBody::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'name_en', 'slug'])
                ->map(fn (CertificationBody $body): array => [
                    'value' => $body->slug,
                    'label' => $body->localizedName(),
                ])
                ->all(),
            'filters' => $filters,
        ]);
    }

    public function show(TrainingScheme $scheme): Response
    {
        abort_unless($scheme->is_published, 404);

        $scheme->load(['field:id,name,name_en,slug', 'certificationBody:id,name,name_en,slug', 'units']);

        return inertia('public/schemes/show', [
            'seo' => PageMeta::make(
                title: $scheme->meta_title ?? $scheme->localizedName(),
                description: $scheme->meta_description ?? $scheme->localizedSummary(),
                image: $scheme->thumbnail_path === null ? null : '/storage/'.$scheme->thumbnail_path,
                schema: [
                    '@context' => 'https://schema.org',
                    '@type' => 'Course',
                    'name' => $scheme->localizedName(),
                    'description' => $scheme->localizedSummary() ?? $scheme->localizedName(),
                    'url' => route('schemes.show', $scheme),
                    'provider' => [
                        '@type' => 'EducationalOrganization',
                        'name' => setting('company.legal_name'),
                        'url' => route('home'),
                    ],
                    'educationalCredentialAwarded' => $scheme->certificationBody?->localizedName(),
                    ...($scheme->base_price === null ? [] : [
                        'offers' => [
                            '@type' => 'Offer',
                            'price' => $scheme->base_price,
                            'priceCurrency' => 'IDR',
                        ],
                    ]),
                ],
                breadcrumbs: [
                    __('ui.nav.schemes') => route('schemes.index'),
                    $scheme->localizedName() => route('schemes.show', $scheme),
                ],
            ),
            'scheme' => [
                'code' => $scheme->code,
                'name' => $scheme->localizedName(),
                'nameEn' => $scheme->alternateName(),
                'slug' => $scheme->slug,
                'summary' => $scheme->localizedSummary(),
                'description' => $scheme->description,
                'targetAudience' => $scheme->target_audience,
                'requirements' => $scheme->requirements ?? [],
                'learningOutcomes' => $scheme->learning_outcomes ?? [],
                'facilities' => $scheme->facilities ?? [],
                'durationDays' => $scheme->duration_days,
                'durationHours' => $scheme->duration_hours,
                'certificationBody' => $scheme->certificationBody?->localizedName(),
                'certificateValidityMonths' => $scheme->certificate_validity_months,
                'basePrice' => $scheme->base_price,
                'thumbnailPath' => $scheme->thumbnail_path,
                'brochurePath' => $scheme->brochure_path,
                'metaTitle' => $scheme->meta_title,
                'metaDescription' => $scheme->meta_description,
                'field' => $this->fieldPayload($scheme->field),
                'units' => $scheme->units->map->only(['code', 'title'])->all(),
            ],
            'batches' => fn () => $this->withSeatsTaken(Batch::publiclyVisible())
                ->upcoming()
                ->where('training_scheme_id', $scheme->id)
                ->get()
                ->map(fn (Batch $batch): array => [
                    'code' => $batch->code,
                    'startDate' => $batch->start_date->toDateString(),
                    'endDate' => $batch->end_date->toDateString(),
                    'locationName' => $batch->location_name,
                    'deliveryMode' => $batch->delivery_mode->label(),
                    'price' => $batch->effectivePrice(),
                    'basePrice' => $batch->price,
                    'seatsLeft' => $batch->seatsLeft(),
                    'quota' => $batch->quota,
                    'acceptsRegistration' => $batch->acceptsRegistration(),
                ])
                ->all(),
            'relatedSchemes' => fn () => TrainingScheme::published()
                ->where('training_field_id', $scheme->training_field_id)
                ->whereKeyNot($scheme->id)
                ->limit(3)
                ->get(['name', 'name_en', 'slug', 'summary', 'summary_en', 'thumbnail_path'])
                ->map(fn (TrainingScheme $related): array => [
                    'name' => $related->localizedName(),
                    'slug' => $related->slug,
                    'summary' => $related->localizedSummary(),
                    'thumbnail_path' => $related->thumbnail_path,
                ])
                ->all(),
            'testimonials' => fn () => Testimonial::published()
                ->where('training_scheme_id', $scheme->id)
                ->limit(3)
                ->get(['name', 'job_title', 'company_name', 'content', 'rating'])
                ->all(),
            'faqs' => fn () => Faq::published()
                ->where('group', 'pelatihan')
                ->get(['question', 'answer'])
                ->all(),
        ]);
    }

    /**
     * Bidang pelatihan untuk kartu dan penyaring.
     *
     * Dipakai di index maupun show, dan menangani bidang yang kosong —
     * skema boleh tidak terikat bidang mana pun.
     *
     * @return array{name: string, slug: string}|null
     */
    private function fieldPayload(?TrainingField $field): ?array
    {
        if ($field === null) {
            return null;
        }

        return ['name' => $field->localizedName(), 'slug' => $field->slug];
    }
}
