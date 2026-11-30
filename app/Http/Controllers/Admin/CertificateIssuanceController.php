<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Certification\Actions\IssueCertificate;
use App\Modules\Certification\Enums\CertificateIssuer;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Jobs\GenerateCertificatePdf;
use App\Modules\Certification\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificateEligibility;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\AttendanceSummary;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Penerbitan sertifikat per batch.
 *
 * Berada di composition root, bukan di dalam modul Certification. Satu
 * keputusan "layak terbit" menggabungkan empat modul sekaligus —
 * pendaftaran (Enrollment), kehadiran (Enrollment), kelas online
 * (Learning), dan hasil asesmen (Certification) — dan tidak satu pun dari
 * mereka boleh mengimpor yang lain. Aturannya sendiri tetap tinggal di
 * CertificateEligibility; yang dikerjakan di sini hanya mengumpulkan
 * faktanya.
 */
class CertificateIssuanceController
{
    public function __construct(
        private readonly CertificateEligibility $eligibility,
        private readonly AttendanceSummary $attendance,
        private readonly IssueCertificate $issue,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('create', Certificate::class);

        $filters = $request->validate([
            'batch' => ['nullable', 'integer', 'exists:batches,id'],
            'tipe' => ['nullable', 'string', 'in:pelatihan,kompetensi'],
        ]);

        $type = CertificateType::tryFrom($filters['tipe'] ?? '') ?? CertificateType::Pelatihan;
        $batch = isset($filters['batch'])
            ? Batch::query()
                ->with('scheme:id,name,code,certificate_validity_months')
                ->find((int) $filters['batch'])
            : null;

        return inertia('admin/certificates/issue', [
            'batches' => Batch::query()
                ->with('scheme:id,name')
                ->orderByDesc('start_date')
                ->limit(60)
                ->get(['id', 'code', 'title', 'training_scheme_id', 'start_date'])
                ->map(fn (Batch $b): array => [
                    'id' => $b->getKey(),
                    'code' => $b->code,
                    'schemeName' => $b->scheme->name,
                    'startDate' => $b->start_date->toDateString(),
                ])
                ->all(),
            'types' => array_map(
                fn (CertificateType $t): array => ['value' => $t->value, 'label' => $t->label()],
                CertificateType::cases(),
            ),
            'issuers' => array_map(
                fn (CertificateIssuer $i): array => ['value' => $i->value, 'label' => $i->label()],
                CertificateIssuer::cases(),
            ),
            'filters' => ['batch' => $batch?->getKey(), 'tipe' => $type->value],
            'batch' => $batch === null ? null : [
                'id' => $batch->getKey(),
                'code' => $batch->code,
                'schemeName' => $batch->scheme->name,
                'validityMonths' => $batch->scheme->certificate_validity_months,
            ],
            'candidates' => $batch === null ? [] : $this->candidates($batch, $type),
            'minimumAttendance' => $this->eligibility->minimumAttendance(),
        ]);
    }

    /**
     * Peserta sebuah batch beserta alasan yang menghalangi sertifikatnya.
     *
     * @return list<array<string, mixed>>
     */
    private function candidates(Batch $batch, CertificateType $type): array
    {
        $enrollments = Enrollment::query()
            ->where('batch_id', $batch->getKey())
            ->whereNotIn('status', [
                EnrollmentStatus::Draft,
                EnrollmentStatus::Cancelled,
                EnrollmentStatus::Refunded,
            ])
            ->with('participant:id,name,email')
            ->orderBy('id')
            ->get();

        if ($enrollments->isEmpty()) {
            return [];
        }

        $ids = $enrollments->modelKeys();
        $sessionCount = $batch->sessions()->count();

        $competentIds = Assessment::query()
            ->competent()
            ->whereIn('enrollment_id', $ids)
            ->pluck('enrollment_id')
            ->all();

        $issued = Certificate::query()
            ->whereIn('enrollment_id', $ids)
            ->where('type', $type->value)
            ->get(['enrollment_id', 'certificate_number'])
            ->keyBy('enrollment_id');

        /*
         * Kelas online yang menyertai skema ini. Bila skema tidak punya
         * kelas, syaratnya tidak berlaku sama sekali — bukan dianggap
         * belum selesai.
         */
        $courseIds = Course::query()
            ->where('training_scheme_id', $batch->training_scheme_id)
            ->pluck('id')
            ->all();

        $completedCourseEnrollments = $courseIds === [] ? [] : CourseEnrollment::query()
            ->whereIn('enrollment_id', $ids)
            ->whereIn('course_id', $courseIds)
            ->whereNotNull('completed_at')
            ->pluck('enrollment_id')
            ->all();

        $summaries = $this->attendance->forEnrollments(array_values($ids));

        $rows = [];

        foreach ($enrollments as $enrollment) {
            $summary = $summaries[$enrollment->getKey()];
            $certificate = $issued->get($enrollment->getKey());

            $blockers = $this->eligibility->blockers(
                type: $type,
                isVerified: $enrollment->status->isVerified(),
                isCompetent: in_array($enrollment->getKey(), $competentIds, true),
                sessionCount: $sessionCount,
                attendanceCounted: $summary['counted'],
                attendancePercent: $summary['percent'],
                hasOnlineCourse: $courseIds !== [],
                onlineCourseCompleted: in_array($enrollment->getKey(), $completedCourseEnrollments, true),
            );

            $rows[] = [
                'enrollmentId' => $enrollment->getKey(),
                'registrationNumber' => $enrollment->registration_number,
                'participantName' => $enrollment->participant->name,
                'statusLabel' => $enrollment->status->label(),
                'attendancePercent' => $summary['percent'],
                'attendanceCounted' => $summary['counted'],
                'attendancePresent' => $summary['present'],
                'blockers' => $blockers,
                'eligible' => $blockers === [] && $certificate === null,
                'certificateNumber' => $certificate?->certificate_number,
            ];
        }

        return $rows;
    }

    /**
     * Menerbitkan sertifikat bagi peserta terpilih dalam satu batch.
     *
     * Satu dan banyak ditangani jalur yang sama: penerbitan massal hanyalah
     * daftar yang lebih panjang, dan memisahkannya menjadi dua jalur
     * berarti dua tempat yang harus sama-sama benar.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Certificate::class);

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'type' => ['required', 'string', 'in:pelatihan,kompetensi'],
            'issuer' => ['required', 'string', 'in:kita,lsp,kemnaker,migas'],
            'issuer_name' => ['nullable', 'string', 'max:180'],
            'enrollment_ids' => ['required', 'array', 'min:1', 'max:200'],
            'enrollment_ids.*' => ['integer'],
        ], [
            'enrollment_ids.required' => 'Pilih setidaknya satu peserta.',
        ]);

        $batch = Batch::query()->with('scheme')->findOrFail((int) $validated['batch_id']);
        $type = CertificateType::from($validated['type']);

        /*
         * Kelayakan dihitung ulang di sini, tidak diambil dari formulir.
         * Nilai yang dikirim peramban dapat diubah siapa saja, dan daftar
         * yang dilihat staf bisa sudah basi — presensi mungkin berubah
         * sejak halaman dibuka.
         */
        $eligible = collect($this->candidates($batch, $type))
            ->filter(fn (array $c): bool => $c['eligible'] === true)
            ->pluck('enrollmentId')
            ->intersect($validated['enrollment_ids'])
            ->values();

        if ($eligible->isEmpty()) {
            return back()->withErrors([
                'enrollment_ids' => 'Tidak ada peserta terpilih yang memenuhi syarat. Muat ulang halaman untuk melihat alasannya.',
            ]);
        }

        $user = $request->user();
        $issued = 0;

        foreach (Enrollment::with('participant')->findMany($eligible) as $enrollment) {
            $certificate = $this->issue->handle($enrollment, $user, $type, [
                'issuer' => CertificateIssuer::from($validated['issuer']),
                'issuerName' => $validated['issuer_name'] ?? null,
                'validMonths' => $batch->scheme->certificate_validity_months,
                'schemeCode' => $batch->scheme->code,
                'schemeName' => $batch->scheme->name,
            ]);

            GenerateCertificatePdf::dispatch($certificate->getKey());
            $issued++;
        }

        $skipped = count($validated['enrollment_ids']) - $issued;

        return back()->with('success', $skipped === 0
            ? "{$issued} sertifikat diterbitkan."
            : "{$issued} sertifikat diterbitkan, {$skipped} dilewati karena belum memenuhi syarat atau sudah punya sertifikat.");
    }
}
