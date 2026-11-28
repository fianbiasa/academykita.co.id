<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Http\Controllers\Admin;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Http\Requests\StoreBatchRequest;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class BatchController
{
    public function index(Request $request): Response
    {
        return inertia('admin/batches/index', [
            'batches' => Batch::query()
                ->with('scheme:id,name')
                ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
                ->orderByDesc('start_date')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Batch $batch): array => [
                    'id' => $batch->id,
                    'code' => $batch->code,
                    'schemeName' => $batch->scheme->name,
                    'startDate' => $batch->start_date->toDateString(),
                    'endDate' => $batch->end_date->toDateString(),
                    'quota' => $batch->quota,
                    'price' => $batch->price,
                    'status' => $batch->status->value,
                    'statusLabel' => $batch->status->label(),
                    'isPrivate' => $batch->company_id !== null,
                ]),
            'statuses' => $this->statusOptions(),
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function create(): Response
    {
        return inertia('admin/batches/form', $this->formOptions() + ['batch' => null]);
    }

    public function store(StoreBatchRequest $request): RedirectResponse
    {
        Batch::create($request->validated() + ['created_by' => $request->user()->id]);

        return to_route('admin.batches.index')->with('success', 'Batch berhasil dibuat.');
    }

    public function edit(Batch $batch): Response
    {
        return inertia('admin/batches/form', $this->formOptions() + [
            'batch' => [
                'id' => $batch->id,
                'training_scheme_id' => $batch->training_scheme_id,
                'company_id' => $batch->company_id,
                'code' => $batch->code,
                'title' => $batch->title,
                'delivery_mode' => $batch->delivery_mode->value,
                'location_name' => $batch->location_name,
                'address' => $batch->address,
                'maps_url' => $batch->maps_url,
                'online_meeting_url' => $batch->online_meeting_url,
                'start_date' => $batch->start_date->toDateString(),
                'end_date' => $batch->end_date->toDateString(),
                'registration_closes_at' => $batch->registration_closes_at?->toDateString(),
                'quota' => $batch->quota,
                'min_participants' => $batch->min_participants,
                'price' => $batch->price,
                'early_bird_price' => $batch->early_bird_price,
                'early_bird_until' => $batch->early_bird_until?->toDateString(),
                'status' => $batch->status->value,
                'notes' => $batch->notes,
            ],
        ]);
    }

    public function update(StoreBatchRequest $request, Batch $batch): RedirectResponse
    {
        $batch->update($request->validated());

        return to_route('admin.batches.index')->with('success', 'Batch berhasil diperbarui.');
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        $batch->delete();

        return back()->with('success', 'Batch diarsipkan.');
    }

    /**
     * Menyalin batch untuk mempercepat penjadwalan berulang.
     */
    public function duplicate(Batch $batch): RedirectResponse
    {
        $copy = $batch->replicate(['code', 'status']);
        $copy->code = $batch->code.'-SALINAN-'.now()->format('His');
        $copy->status = BatchStatus::Draft;
        $copy->save();

        return to_route('admin.batches.edit', $copy)->with('success', 'Batch disalin sebagai draf.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'schemes' => TrainingScheme::orderBy('name')->get(['id', 'name', 'code', 'base_price'])->all(),
            'deliveryModes' => collect(DeliveryMode::cases())
                ->map(fn (DeliveryMode $mode): array => ['value' => $mode->value, 'label' => $mode->label()])
                ->all(),
            'statuses' => $this->statusOptions(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (BatchStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            BatchStatus::cases(),
        );
    }
}
