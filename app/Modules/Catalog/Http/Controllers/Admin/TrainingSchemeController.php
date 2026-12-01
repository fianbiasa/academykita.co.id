<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Http\Requests\StoreTrainingSchemeRequest;
use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class TrainingSchemeController
{
    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(Request $request): Response
    {
        return inertia('admin/schemes/index', [
            'schemes' => TrainingScheme::query()
                ->with(['field:id,name', 'certificationBody:id,name,name_en'])
                ->when($request->string('cari')->toString(), fn ($q, $term) => $q->where(
                    fn ($w) => $w->where('name', 'like', cari_like($term))->orWhere('code', 'like', cari_like($term)),
                ))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (TrainingScheme $scheme): array => [
                    'id' => $scheme->id,
                    'code' => $scheme->code,
                    'name' => $scheme->name,
                    'slug' => $scheme->slug,
                    'fieldName' => $scheme->field?->name,
                    'certificationBody' => $scheme->certificationBody?->localizedName(),
                    'basePrice' => $scheme->base_price,
                    'isPublished' => $scheme->is_published,
                    'isFeatured' => $scheme->is_featured,
                ]),
            'filters' => ['cari' => $request->string('cari')->toString()],
        ]);
    }

    public function create(): Response
    {
        return inertia('admin/schemes/form', $this->formOptions() + ['scheme' => null]);
    }

    public function store(StoreTrainingSchemeRequest $request): RedirectResponse
    {
        TrainingScheme::create($this->withUploads($request, null));

        return to_route('admin.schemes.index')->with('success', 'Skema pelatihan berhasil dibuat.');
    }

    public function edit(TrainingScheme $scheme): Response
    {
        return inertia('admin/schemes/form', $this->formOptions() + [
            'scheme' => [
                'id' => $scheme->id,
                'training_field_id' => $scheme->training_field_id,
                'code' => $scheme->code,
                'name' => $scheme->name,
                'name_en' => $scheme->name_en,
                'slug' => $scheme->slug,
                'summary' => $scheme->summary,
                'description' => $scheme->description,
                'target_audience' => $scheme->target_audience,
                'requirements' => $scheme->requirements ?? [],
                'learning_outcomes' => $scheme->learning_outcomes ?? [],
                'learning_outcomes_en' => $scheme->learning_outcomes_en ?? [],
                'facilities' => $scheme->facilities ?? [],
                'duration_days' => $scheme->duration_days,
                'duration_hours' => $scheme->duration_hours,
                'delivery_modes' => $scheme->delivery_modes ?? [],
                'certification_body_id' => $scheme->certification_body_id,
                'certificate_validity_months' => $scheme->certificate_validity_months,
                'base_price' => $scheme->base_price,
                'is_featured' => $scheme->is_featured,
                'is_published' => $scheme->is_published,
                'sort_order' => $scheme->sort_order,
                'meta_title' => $scheme->meta_title,
                'meta_description' => $scheme->meta_description,
                'thumbnail_path' => $scheme->thumbnail_path,
                'brochure_path' => $scheme->brochure_path,
            ],
        ]);
    }

    public function update(StoreTrainingSchemeRequest $request, TrainingScheme $scheme): RedirectResponse
    {
        $scheme->update($this->withUploads($request, $scheme));

        return to_route('admin.schemes.index')->with('success', 'Skema pelatihan berhasil diperbarui.');
    }

    public function destroy(TrainingScheme $scheme): RedirectResponse
    {
        $scheme->delete();

        return back()->with('success', 'Skema pelatihan diarsipkan.');
    }

    /**
     * Menukar berkas unggahan menjadi path tersimpan.
     *
     * @return array<string, mixed>
     */
    private function withUploads(StoreTrainingSchemeRequest $request, ?TrainingScheme $scheme): array
    {
        $data = $request->validated();
        unset($data['thumbnail'], $data['brochure']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $this->uploader->replace(
                $scheme?->thumbnail_path,
                $request->file('thumbnail'),
                'skema/thumbnail',
            );
        }

        if ($request->hasFile('brochure')) {
            $data['brochure_path'] = $this->uploader->replace(
                $scheme?->brochure_path,
                $request->file('brochure'),
                'skema/brosur',
            );
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'fields' => TrainingField::orderBy('sort_order')->get(['id', 'name'])->all(),
            'certificationBodies' => CertificationBody::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (CertificationBody $body): array => [
                    'value' => $body->id,
                    'label' => $body->name,
                ])->all(),
            'deliveryModes' => collect(DeliveryMode::cases())
                ->map(fn (DeliveryMode $mode): array => [
                    'value' => $mode->value,
                    'label' => $mode->label(),
                ])->all(),
        ];
    }
}
