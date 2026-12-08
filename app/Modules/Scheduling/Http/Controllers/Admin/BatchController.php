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
use App\Modules\Corporate\Models\Company;
use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Scheduling\Enums\BatchMentorRole;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Http\Requests\StoreBatchRequest;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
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
        return inertia('admin/batches/form', $this->formOptions() + ['batch' => null, 'mentors' => []]);
    }

    public function store(StoreBatchRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $batch = DB::transaction(function () use ($data, $request): Batch {
            $batch = Batch::create(
                Arr::except($data, ['mentors']) + ['created_by' => $request->user()->id],
            );

            $this->simpanPengajar($batch, $data['mentors'] ?? []);

            return $batch;
        });

        return to_route('admin.batches.edit', $batch)->with('success', 'Batch berhasil dibuat.');
    }

    public function edit(Batch $batch): Response
    {
        $batch->load('mentors');

        return inertia('admin/batches/form', $this->formOptions() + [
            'mentors' => $batch->mentors->map(fn (User $mentor): array => [
                'user_id' => (int) $mentor->id,
                'role' => (string) $mentor->getRelationValue('pivot')->role,
                'fee' => $mentor->getRelationValue('pivot')->fee === null
                    ? null
                    : (int) round((float) $mentor->getRelationValue('pivot')->fee),
            ])->all(),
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
                'whatsapp_group_url' => $batch->whatsapp_group_url,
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
        $data = $request->validated();

        DB::transaction(function () use ($batch, $data): void {
            $batch->update(Arr::except($data, ['mentors']));

            $this->simpanPengajar($batch, $data['mentors'] ?? []);
        });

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
        /*
         * Tautan grup WhatsApp sengaja tidak ikut tersalin.
         *
         * Grupnya milik satu angkatan, bukan milik skemanya. Bila ikut,
         * peserta batch baru dikirimi undangan ke grup angkatan lama —
         * grup yang sudah selesai, atau yang sedang ramai membahas
         * jadwal yang bukan jadwalnya.
         */
        $copy = $batch->replicate(['code', 'status', 'whatsapp_group_url']);
        $copy->code = $batch->code.'-SALINAN-'.now()->format('His');
        $copy->status = BatchStatus::Draft;
        $copy->save();

        return to_route('admin.batches.edit', $copy)->with('success', 'Batch disalin sebagai draf.');
    }

    /**
     * Menulis ulang penugasan pengajar sebuah batch.
     *
     * Dihapus lalu ditulis ulang, bukan di-sync: kunci uniknya
     * (batch, pengajar, peran) mengizinkan satu orang muncul dua kali
     * pada batch yang sama — instruktur utama yang juga asesornya — dan
     * sync() tidak dapat menyatakan itu karena berkunci pada pengajarnya
     * saja.
     *
     * @param  array<int, array{user_id?: int|null, role?: string|null, fee?: mixed}>  $baris
     */
    private function simpanPengajar(Batch $batch, array $baris): void
    {
        $batch->mentors()->detach();

        $terpasang = [];

        foreach ($baris as $satu) {
            $pengajarId = $satu['user_id'] ?? null;

            if ($pengajarId === null) {
                continue;
            }

            $peran = $satu['role'] ?? BatchMentorRole::Lead->value;
            $kunci = "{$pengajarId}:{$peran}";

            /*
             * Pasangan yang sama disaring di sini, bukan dibiarkan
             * menabrak indeks unik. Dua baris identik adalah kekeliruan
             * mengisi formulir, dan jawabannya bukan layar galat
             * melainkan diabaikan diam-diam — yang tersimpan tetap
             * persis seperti yang dimaksud staf.
             */
            if (isset($terpasang[$kunci])) {
                continue;
            }

            $terpasang[$kunci] = true;

            $batch->mentors()->attach($pengajarId, [
                'role' => $peran,
                'fee' => ($satu['fee'] ?? null) === null ? null : (float) $satu['fee'],
            ]);
        }
    }

    /**
     * Perusahaan yang dapat memiliki batch privat.
     *
     * @return list<array{id: int, name: string}>
     */
    private function daftarPerusahaan(): array
    {
        $daftar = [];

        foreach (Company::orderBy('name')->get(['id', 'name']) as $perusahaan) {
            $daftar[] = ['id' => (int) $perusahaan->id, 'name' => $perusahaan->name];
        }

        return $daftar;
    }

    /**
     * @return list<array{id: int, name: string, headline: ?string, isAssessor: bool}>
     */
    private function daftarPengajar(): array
    {
        $daftar = [];

        $pengajar = User::query()
            ->where('role', UserRole::Mentor->value)
            ->where('is_active', true)
            ->with('mentorProfile')
            ->orderBy('name')
            ->get();

        foreach ($pengajar as $mentor) {
            $daftar[] = [
                'id' => (int) $mentor->id,
                'name' => $mentor->name,
                'headline' => $mentor->mentorProfile?->headline,
                'isAssessor' => (bool) $mentor->mentorProfile?->is_assessor,
            ];
        }

        return $daftar;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'schemes' => TrainingScheme::orderBy('name')->get(['id', 'name', 'code', 'base_price'])->all(),
            'companies' => $this->daftarPerusahaan(),
            'mentorOptions' => $this->daftarPengajar(),
            'mentorRoles' => collect(BatchMentorRole::cases())
                ->map(fn (BatchMentorRole $peran): array => [
                    'value' => $peran->value,
                    'label' => $peran->label(),
                ])
                ->all(),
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
