<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Admin;

use App\Modules\Corporate\Models\Company;
use App\Modules\Enrollment\Actions\EnrollParticipants;
use App\Modules\Enrollment\Actions\ReadParticipantCsv;
use App\Modules\Scheduling\Models\Batch;
use App\Rules\NomorWhatsAppSah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\File;
use Inertia\Response;
use RuntimeException;

/**
 * Pendaftaran peserta oleh staf, satuan maupun massal lewat CSV.
 *
 * Dipakai untuk pelatihan in-house dan peserta susulan yang tidak melalui
 * alur pendaftaran mandiri. Karena itu kuota dan batas waktu pendaftaran
 * sengaja tidak menghalangi — lihat penjagaan di CreateEnrollment yang
 * melewati keduanya untuk sumber manual.
 */
class ManualEnrollmentController
{
    public function __construct(
        private readonly EnrollParticipants $enroller,
        private readonly ReadParticipantCsv $csv,
    ) {}

    public function create(): Response
    {
        return inertia('admin/enrollments/manual', [
            'batches' => Batch::query()
                ->with('scheme:id,name')
                ->whereDate('end_date', '>=', now()->toDateString())
                ->orderBy('start_date')
                ->get()
                ->map(fn (Batch $batch): array => [
                    'id' => $batch->id,
                    'label' => "{$batch->code} — {$batch->scheme->name}",
                    'startDate' => $batch->start_date->toDateString(),
                    'quota' => $batch->quota,
                    'price' => $batch->effectivePrice(),
                ])
                ->all(),
            'companies' => Company::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Company $company): array => [
                    'id' => $company->id,
                    'name' => $company->name,
                ])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180'],
            /*
             * Nomor yang tidak masuk akal sebagai seluler Indonesia
             * tersimpan sebagai null, dan peserta yang didaftarkan staf
             * tanpa nomor tidak akan pernah dapat masuk lewat WhatsApp.
             * Ditolak di sini supaya stafnya tahu saat itu juga.
             */
            'phone' => ['nullable', 'string', 'max:25', new NomorWhatsAppSah],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_note' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'batch_id' => 'batch',
            'name' => 'nama peserta',
            'email' => 'email',
            'phone' => 'telepon',
            'price' => 'harga',
            'discount_amount' => 'potongan',
        ]);

        $batch = Batch::whereKey($validated['batch_id'])->firstOrFail();

        $result = $this->enroller->handle($batch, [$validated]);

        if ($result['created'] === 0) {
            return back()
                ->withErrors(['email' => $result['failures'][0]['reason'] ?? 'Pendaftaran gagal.'])
                ->withInput();
        }

        return back()->with('success', "Peserta {$validated['name']} berhasil didaftarkan.");
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'file' => ['required', File::types(['csv', 'txt'])->max(2 * 1024)],
        ], [], [
            'batch_id' => 'batch',
            'file' => 'berkas CSV',
        ]);

        $batch = Batch::whereKey($validated['batch_id'])->firstOrFail();
        $upload = $request->file('file');

        try {
            $rows = $this->csv->handle($upload);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        if ($rows === []) {
            return back()->withErrors(['file' => 'Berkas tidak memuat satu baris peserta pun.']);
        }

        $companyId = $validated['company_id'] ?? null;

        if ($companyId !== null) {
            $rows = array_map(
                fn (array $row): array => $row + ['company_id' => $companyId],
                $rows,
            );
        }

        $result = $this->enroller->handle($batch, $rows);

        // Hasil sebagian adalah hal wajar pada impor massal, jadi keduanya
        // dilaporkan sekaligus: berapa yang masuk, dan baris mana yang
        // perlu diperbaiki.
        return back()
            ->with('success', "{$result['created']} peserta berhasil didaftarkan ke batch {$batch->code}.")
            ->with('importFailures', $result['failures']);
    }
}
