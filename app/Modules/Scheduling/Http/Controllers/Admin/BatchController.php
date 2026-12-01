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
use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Http\Requests\StoreBatchRequest;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class BatchController
{
    public function __construct(private readonly ActivityRecorder $audit) {}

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
                /*
                 * Dikirim sebagai bilangan bulat, bukan desimal.
                 *
                 * Kolomnya decimal(…,2), sehingga Eloquent memulangkan
                 * "2789500.00" — dan kolom isian angka menampilkannya
                 * sebagai "2789500,00" mengikuti pemisah desimal lokal.
                 * Rupiah tidak pernah bersen; yang terbaca staf hanyalah
                 * angka yang tampak salah ketik.
                 */
                'price' => (int) round((float) $batch->price),
                'early_bird_price' => $batch->early_bird_price === null
                    ? null
                    : (int) round((float) $batch->early_bird_price),
                'early_bird_until' => $batch->early_bird_until?->toDateString(),
                'status' => $batch->status->value,
                'notes' => $batch->notes,
            ],
        ]);
    }

    public function update(StoreBatchRequest $request, Batch $batch): RedirectResponse
    {
        $sebelum = $batch->status;

        $batch->update($request->validated());

        /*
         * Perubahan status dicatat, bukan setiap penyuntingan.
         *
         * Membatalkan atau menutup sebuah batch menyembunyikannya dari
         * situs publik, menghentikan pendaftaran, dan menyentuh peserta
         * yang mungkin sudah membayar — tetapi sebelum baris ini,
         * satu-satunya jejaknya adalah kolom updated_at. Ketika dua batch
         * mendadak berstatus "Dibatalkan", tidak ada cara menjawab siapa
         * yang mengubahnya dan kapan; yang tersisa hanyalah saling
         * bertanya.
         */
        if ($batch->status !== $sebelum) {
            $this->audit->record(
                action: 'batch.status_changed',
                subject: $batch,
                description: "Status batch {$batch->code} diubah dari "
                    ."{$sebelum->label()} menjadi {$batch->status->label()}.",
                properties: [
                    'code' => $batch->code,
                    'dari' => $sebelum->value,
                    'menjadi' => $batch->status->value,
                ],
            );
        }

        return to_route('admin.batches.index')->with('success', 'Batch berhasil diperbarui.');
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        $batch->delete();

        // Mengarsipkan menghilangkan batch dari seluruh daftar. Tanpa
        // catatan ini, batch yang lenyap tidak dapat ditelusuri sama
        // sekali — bahkan updated_at pun tidak berubah.
        $this->audit->record(
            action: 'batch.archived',
            subject: $batch,
            description: "Batch {$batch->code} diarsipkan.",
            properties: ['code' => $batch->code],
        );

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
