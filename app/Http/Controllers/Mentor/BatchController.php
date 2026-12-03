<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\AttendanceSummary;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Batch yang ditugaskan kepada seorang mentor.
 *
 * Di composition root karena memadukan Scheduling (batch, sesi) dengan
 * Enrollment (peserta, kehadiran).
 */
class BatchController
{
    public function __construct(private readonly AttendanceSummary $summary) {}

    public function index(Request $request): Response
    {
        $batches = Batch::query()
            ->whereHas('mentors', fn ($q) => $q->whereKey($request->user()->id))
            ->with('scheme:id,name')
            ->withCount('sessions')
            ->orderByDesc('start_date')
            ->get();

        return inertia('mentor/batches/index', [
            'batches' => $batches->map(fn (Batch $batch): array => [
                'id' => $batch->id,
                'code' => $batch->code,
                'title' => $batch->title,
                'schemeName' => $batch->scheme?->name,
                'startDate' => $batch->start_date->toDateString(),
                'endDate' => $batch->end_date->toDateString(),
                'status' => $batch->status->label(),
                'sessionsCount' => $batch->sessions_count,
            ])->all(),
        ]);
    }

    public function show(Request $request, Batch $batch): Response
    {
        abort_unless($request->user()->can('view', $batch), 403);

        $batch->load(['scheme:id,name', 'sessions.mentor:id,name']);

        /*
         * Hanya pendaftaran yang sudah terverifikasi atau berjalan.
         * Pendaftaran yang masih menunggu pembayaran belum menjadi peserta,
         * dan menampilkannya membuat daftar hadir berisi orang yang belum
         * tentu datang.
         */
        $enrollments = Enrollment::query()
            ->where('batch_id', $batch->getKey())
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
                EnrollmentStatus::Completed->value,
            ])
            ->with('participant:id,name,email,phone')
            ->get();

        $summaries = $this->summary->forEnrollments(array_values($enrollments->modelKeys()));

        $attendance = Attendance::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->groupBy('batch_session_id');

        return inertia('mentor/batches/show', [
            'batch' => [
                'id' => $batch->id,
                'code' => $batch->code,
                'title' => $batch->title,
                'schemeName' => $batch->scheme?->name,
                'startDate' => $batch->start_date->toDateString(),
                'endDate' => $batch->end_date->toDateString(),
            ],
            /*
             * Informasi pembayaran sengaja tidak dikirim. Mentor mengajar;
             * tagihan peserta bukan urusannya, dan mengirimkannya ke klien
             * berarti siapa pun yang membuka alat pengembang dapat
             * membacanya.
             */
            'participants' => $enrollments->map(fn (Enrollment $e): array => [
                'enrollmentId' => $e->id,
                'name' => $e->participant?->name,
                'email' => $e->participant?->email,
                'phone' => $e->participant?->phone,
                'attendance' => $summaries[$e->id],
            ])->all(),
            'sessions' => $batch->sessions->map(fn (BatchSession $s): array => [
                'id' => $s->id,
                'title' => $s->title,
                'date' => $s->session_date->toDateString(),
                'startTime' => $s->start_time,
                'endTime' => $s->end_time,
                'type' => $s->type->label(),
                'mentorName' => $s->mentor?->name,
                'room' => $s->room,
                'onlineMeetingUrl' => $s->online_meeting_url,
                'description' => $s->description,
                'hasMaterial' => $s->material_path !== null,
                'recorded' => ($attendance[$s->id] ?? collect())->count(),
                /*
                 * QR hanya berlaku sampai penghujung hari sesi.
                 * Dihitung di sini, bukan di peramban: peramban dapat
                 * berada di zona waktu mana pun, dan "sudah lewat" yang
                 * dihitung di sana akan berbeda dari yang dipakai tanda
                 * tangan tautannya.
                 */
                'qrExpired' => $s->session_date->endOfDay()->isPast(),
                /*
                 * Kehadiran yang SUDAH tercatat, dikunci id pendaftaran.
                 *
                 * Tanpa ini layar mentor hanya tahu jumlahnya, sehingga
                 * peserta yang sudah memindai QR tidak terlihat sebagai
                 * sudah hadir — dan formulir presensinya terbuka dengan
                 * seluruh pilihan kembali ke "Hadir", menimpa pemindaian
                 * mereka begitu disimpan.
                 */
                'attendance' => ($attendance[$s->id] ?? collect())
                    ->mapWithKeys(fn (Attendance $a): array => [
                        $a->enrollment_id => [
                            'status' => $a->status->value,
                            'method' => $a->method->value,
                            'methodLabel' => $a->method->label(),
                            'note' => $a->note,
                            'checkedInAt' => $a->checked_in_at?->format('H:i'),
                        ],
                    ])
                    ->all(),
            ])->all(),
        ]);
    }
}
