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
use App\Modules\Platform\Support\PageMeta;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BatchController
{
    use CountsBatchSeats;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'bidang' => ['nullable', 'string', 'max:160'],
            'metode' => ['nullable', 'in:offline,online,hybrid'],
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $batches = $this->withSeatsTaken(Batch::publiclyVisible())
            ->upcoming()
            ->with('scheme:id,name,slug,training_field_id', 'scheme.field:id,name,slug')
            ->when($filters['bidang'] ?? null, fn ($q, $slug) => $q->whereHas(
                'scheme.field',
                fn ($f) => $f->where('slug', $slug),
            ))
            ->when($filters['metode'] ?? null, fn ($q, $mode) => $q->where('delivery_mode', $mode))
            /*
             * Rentang tanggal, bukan fungsi tanggal basis data.
             * `strftime` yang dipakai sebelumnya hanya ada di SQLite:
             * penyaringan ini berjalan mulus di mesin pengembang dan
             * membalas galat 500 di produksi yang memakai MariaDB.
             * Dijaga PortableSqlGuardTest agar tidak terulang.
             */
            ->when($filters['bulan'] ?? null, function ($q, string $month): void {
                /*
                 * Tanda '!' mengosongkan komponen yang tidak disebut
                 * format. Tanpanya Carbon mewarisi TANGGAL hari ini:
                 * dibuka tanggal 31 Januari, '2026-02' menjadi "31
                 * Februari" yang ternormalisasi ke 3 Maret, dan saringan
                 * "Februari" justru menampilkan batch Maret.
                 */
                $start = CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth();

                $q->whereBetween('start_date', [$start, $start->endOfMonth()]);
            })
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Batch $batch): array => [
                'code' => $batch->code,
                'schemeName' => $batch->scheme->localizedName(),
                'schemeSlug' => $batch->scheme->slug,
                'fieldName' => $batch->scheme->field?->localizedName(),
                'startDate' => $batch->start_date->toDateString(),
                'endDate' => $batch->end_date->toDateString(),
                'locationName' => $batch->location_name,
                'deliveryMode' => $batch->delivery_mode->label(),
                'price' => $batch->effectivePrice(),
                'seatsLeft' => $batch->seatsLeft(),
                'quota' => $batch->quota,
                'acceptsRegistration' => $batch->acceptsRegistration(),
            ]);

        return inertia('public/batches/index', [
            'seo' => PageMeta::make(
                title: __('ui.seo.batches.title'),
                description: __('ui.seo.batches.description'),
                breadcrumbs: [__('ui.nav.batches') => route('batches.index')],
            ),
            'batches' => $batches,
            'fields' => TrainingField::published()->get(['name', 'slug'])->all(),
            'filters' => $filters,
            // Kalender memuat rentang lebih luas daripada halaman daftar yang
            // terpaginasi, sehingga sebuah bulan tidak tampak kosong hanya
            // karena batch-nya berada di halaman berikutnya.
            'calendar' => Inertia::defer(fn (): array => $this->calendar($filters)),
        ]);
    }

    /**
     * Batch dikelompokkan per tanggal mulai untuk tampilan kalender.
     *
     * @param  array<string, mixed>  $filters
     * @return array<array<int, array<string, mixed>>>
     */
    private function calendar(array $filters): array
    {
        return $this->withSeatsTaken(Batch::publiclyVisible())
            ->upcoming()
            ->with('scheme:id,name,slug,training_field_id')
            ->when($filters['bidang'] ?? null, fn ($q, $slug) => $q->whereHas(
                'scheme.field',
                fn ($f) => $f->where('slug', $slug),
            ))
            ->when($filters['metode'] ?? null, fn ($q, $mode) => $q->where('delivery_mode', $mode))
            ->where('start_date', '<=', today()->addMonths(6))
            ->get()
            ->groupBy(fn (Batch $batch): string => $batch->start_date->toDateString())
            ->map(fn ($items): array => $items
                ->map(fn (Batch $batch): array => [
                    'code' => $batch->code,
                    'schemeName' => $batch->scheme->localizedName(),
                    'seatsLeft' => $batch->seatsLeft(),
                    'acceptsRegistration' => $batch->acceptsRegistration(),
                ])
                ->all())
            ->all();
    }

    public function show(Batch $batch): Response
    {
        abort_unless(
            $batch->status->isPubliclyVisible() && $batch->company_id === null,
            404,
        );

        $batch->load(['scheme.field', 'sessions.mentor:id,name', 'mentors']);
        $this->loadSeatsTaken($batch);

        return inertia('public/batches/show', [
            'seo' => PageMeta::make(
                title: $batch->title ?? $batch->scheme->localizedName(),
                description: $batch->scheme->localizedSummary(),
                breadcrumbs: [
                    __('ui.nav.batches') => route('batches.index'),
                    $batch->code => route('batches.show', $batch),
                ],
            ),
            'batch' => [
                'code' => $batch->code,
                'title' => $batch->title,
                'startDate' => $batch->start_date->toDateString(),
                'endDate' => $batch->end_date->toDateString(),
                'registrationClosesAt' => $batch->registration_closes_at?->toDateString(),
                'locationName' => $batch->location_name,
                'address' => $batch->address,
                'mapsUrl' => $batch->maps_url,
                'deliveryMode' => $batch->delivery_mode->label(),
                'price' => $batch->effectivePrice(),
                'basePrice' => $batch->price,
                'earlyBirdUntil' => $batch->early_bird_until?->toDateString(),
                'quota' => $batch->quota,
                'seatsLeft' => $batch->seatsLeft(),
                'status' => $batch->status->label(),
                'acceptsRegistration' => $batch->acceptsRegistration(),
                'scheme' => [
                    'name' => $batch->scheme->localizedName(),
                    'slug' => $batch->scheme->slug,
                    'summary' => $batch->scheme->localizedSummary(),
                    'certificationBody' => $batch->scheme->certificationBody?->localizedName(),
                    'fieldName' => $batch->scheme->field?->localizedName(),
                ],
                'sessions' => $batch->sessions->map(fn (BatchSession $session): array => [
                    'title' => $session->title,
                    'date' => $session->session_date->toDateString(),
                    'startTime' => $session->start_time,
                    'endTime' => $session->end_time,
                    'type' => $session->type->label(),
                    'mentorName' => $session->mentor?->name,
                ])->all(),
                'mentors' => $batch->mentors->map(fn (User $mentor): array => [
                    'name' => $mentor->name,
                    'jobTitle' => $mentor->job_title,
                ])->all(),
            ],
        ]);
    }
}
