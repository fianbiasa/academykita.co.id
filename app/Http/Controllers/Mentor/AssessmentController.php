<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Modules\Certification\Enums\AssessmentMethod;
use App\Modules\Certification\Enums\AssessmentResult;
use App\Modules\Certification\Enums\AssessmentType;
use App\Modules\Certification\Models\Assessment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Response;

/**
 * Asesmen kompetensi oleh asesor.
 *
 * Di composition root karena memadukan Certification dengan Scheduling —
 * kewenangan asesor ditentukan penugasannya pada batch, dan kedua modul
 * itu tidak boleh saling mengimpor.
 */
class AssessmentController
{
    public function index(Request $request): Response
    {
        $batchIds = $this->assignedBatchIds($request);

        $enrollments = Enrollment::query()
            ->whereIn('batch_id', $batchIds)
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
                EnrollmentStatus::Completed->value,
            ])
            ->with(['participant:id,name', 'batch:id,code,training_scheme_id', 'batch.scheme:id,name'])
            ->get();

        /*
         * Asesmen diambil terpisah, bukan lewat relasi pada Enrollment.
         * Modul Enrollment tidak boleh mengimpor Certification, sehingga
         * relasi itu tidak dapat ada — penggabungannya dikerjakan di
         * composition root ini.
         */
        $assessments = Assessment::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('enrollment_id');

        return inertia('mentor/assessments/index', [
            'isAssessor' => (bool) $request->user()->mentorProfile?->is_assessor,
            'participants' => $enrollments->map(fn (Enrollment $e): array => [
                'enrollmentId' => $e->id,
                'name' => $e->participant?->name,
                'registrationNumber' => $e->registration_number,
                'batchCode' => $e->batch?->code,
                'schemeName' => $e->batch?->scheme?->name,
                'assessments' => ($assessments[$e->id] ?? collect())->map(fn (Assessment $a): array => [
                    'id' => $a->id,
                    'typeLabel' => $a->type->label(),
                    'methodLabel' => $a->method->label(),
                    'result' => $a->result->value,
                    'resultLabel' => $a->result->label(),
                    'score' => $a->score,
                    'conductedAt' => $a->conducted_at?->toDateString(),
                    'notes' => $a->notes,
                    'lspName' => $a->lsp_name,
                ])->all(),
            ])->all(),
            'types' => $this->options(AssessmentType::cases()),
            'methods' => $this->options(AssessmentMethod::cases()),
            'results' => $this->options(AssessmentResult::cases()),
        ]);
    }

    public function store(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $this->authorizeAssessment($request, $enrollment);

        $validated = $this->validateAssessment($request);

        Assessment::create($validated + [
            'enrollment_id' => $enrollment->getKey(),
            'assessor_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Hasil asesmen tersimpan.');
    }

    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        $enrollment = $assessment->enrollment;
        abort_if($enrollment === null, 404);

        $this->authorizeAssessment($request, $enrollment);

        $assessment->update($this->validateAssessment($request) + [
            'assessor_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Hasil asesmen diperbarui.');
    }

    /**
     * Dua lapis: lisensi asesor, dan penugasan pada batch peserta itu.
     *
     * Lisensi saja tidak cukup — asesor mana pun akan dapat menilai
     * peserta batch yang tidak ada hubungannya dengannya.
     */
    private function authorizeAssessment(Request $request, Enrollment $enrollment): void
    {
        abort_unless(
            $request->user()->can('record', new Assessment),
            403,
            'Hanya asesor berlisensi yang dapat menetapkan hasil asesmen.',
        );

        $batch = Batch::whereKey($enrollment->batch_id)->first();

        abort_if($batch === null, 404);
        abort_unless($request->user()->can('manage', $batch), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAssessment(Request $request): array
    {
        return $request->validate([
            'type' => ['required', new Enum(AssessmentType::class)],
            'method' => ['required', new Enum(AssessmentMethod::class)],
            'result' => ['required', new Enum(AssessmentResult::class)],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'conducted_at' => ['nullable', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lsp_name' => ['nullable', 'string', 'max:150'],
            'lsp_registration_number' => ['nullable', 'string', 'max:80'],
        ], [], [
            'type' => 'jenis asesmen',
            'method' => 'metode',
            'result' => 'hasil',
            'score' => 'nilai',
            'conducted_at' => 'tanggal pelaksanaan',
            'notes' => 'catatan',
            'lsp_name' => 'nama LSP',
        ]);
    }

    /**
     * @return list<int>
     */
    private function assignedBatchIds(Request $request): array
    {
        return array_values(array_map(intval(...), Batch::query()
            ->whereHas('mentors', fn ($q) => $q->whereKey($request->user()->id))
            ->pluck('id')
            ->all()));
    }

    /**
     * @param  array<int, AssessmentType|AssessmentMethod|AssessmentResult>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_values(array_map(
            fn (AssessmentType|AssessmentMethod|AssessmentResult $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            $cases,
        ));
    }
}
