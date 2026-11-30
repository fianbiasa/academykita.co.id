<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Admin;

use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Platform\Models\EmailMessage;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Response;
use LogicException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnrollmentController
{
    public function __construct(private readonly ActivityRecorder $audit) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:30'],
            'batch' => ['nullable', 'string', 'max:40'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        return inertia('admin/enrollments/index', [
            'enrollments' => Enrollment::query()
                ->with(['batch:id,code,training_scheme_id,start_date', 'batch.scheme:id,name', 'participant:id,name,email'])
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['batch'] ?? null, fn ($q, $code) => $q->whereHas(
                    'batch',
                    fn ($b) => $b->where('code', $code),
                ))
                ->when($filters['cari'] ?? null, fn ($q, $term) => $q->where(
                    fn ($w) => $w->where('registration_number', 'like', cari_like($term))
                        ->orWhereHas('participant', fn ($p) => $p
                            ->where('name', 'like', cari_like($term))
                            ->orWhere('email', 'like', cari_like($term))),
                ))
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Enrollment $e): array => [
                    'registrationNumber' => $e->registration_number,
                    'participantName' => $e->participant->name,
                    'participantEmail' => $e->participant->email,
                    'schemeName' => $e->batch->scheme->name,
                    'batchCode' => $e->batch->code,
                    'startDate' => $e->batch->start_date->toDateString(),
                    'status' => $e->status->value,
                    'statusLabel' => $e->status->label(),
                    'sourceLabel' => $e->source->label(),
                    'totalAmount' => $e->total_amount,
                    'createdAt' => $e->created_at?->toDateString(),
                ]),
            'statuses' => array_map(
                fn (EnrollmentStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                EnrollmentStatus::cases(),
            ),
            'batches' => Batch::orderByDesc('start_date')
                ->limit(50)
                ->get(['code'])
                ->pluck('code')
                ->all(),
            'filters' => $filters,
            'counts' => [
                'pendingDocuments' => EnrollmentDocument::where('status', ReviewStatus::Pending->value)->count(),
                'pendingPayment' => Enrollment::where('status', EnrollmentStatus::PendingPayment->value)->count(),
                'readyToVerify' => Enrollment::where('status', EnrollmentStatus::Paid->value)->count(),
            ],
        ]);
    }

    public function show(Enrollment $enrollment): Response
    {
        $enrollment->load(['batch.scheme', 'participant.participantProfile', 'documents.reviewer', 'verifier']);

        $payment = Payment::where('payable_type', $enrollment->getMorphClass())
            ->where('payable_id', $enrollment->getKey())
            ->with('proofs')
            ->latest()
            ->first();

        $profile = $enrollment->participant->participantProfile;

        return inertia('admin/enrollments/show', [
            'enrollment' => [
                'registrationNumber' => $enrollment->registration_number,
                'status' => $enrollment->status->value,
                'statusLabel' => $enrollment->status->label(),
                'sourceLabel' => $enrollment->source->label(),
                'price' => $enrollment->price,
                'discountAmount' => $enrollment->discount_amount,
                'totalAmount' => $enrollment->total_amount,
                'notes' => $enrollment->notes,
                'createdAt' => $enrollment->created_at?->toDateTimeString(),
                'verifiedAt' => $enrollment->verified_at?->toDateTimeString(),
                'verifierName' => $enrollment->verifier?->name,
                'canVerify' => $enrollment->status === EnrollmentStatus::Paid
                    && $enrollment->allDocumentsApproved(),
                'allDocumentsApproved' => $enrollment->allDocumentsApproved(),
                'participant' => [
                    'name' => $enrollment->participant->name,
                    'email' => $enrollment->participant->email,
                    'phone' => $enrollment->participant->phone,
                    // NIK sengaja TIDAK dikirim ke klien. Staf cukup melihat
                    // pindaian KTP; menampilkan NIK di daftar memperbesar
                    // permukaan kebocoran tanpa manfaat operasional.
                    'birthPlace' => $profile?->birth_place,
                    'birthDate' => $profile?->birth_date?->toDateString(),
                    'city' => $profile?->city,
                    'companyName' => $profile?->company_name,
                    'jobTitle' => $profile?->job_title,
                ],
                'batch' => [
                    'id' => $enrollment->batch->id,
                    'code' => $enrollment->batch->code,
                    'schemeName' => $enrollment->batch->scheme->name,
                    'startDate' => $enrollment->batch->start_date->toDateString(),
                    'endDate' => $enrollment->batch->end_date->toDateString(),
                    'locationName' => $enrollment->batch->location_name,
                ],
                'documents' => $enrollment->documents->map(fn (EnrollmentDocument $d): array => [
                    'id' => $d->id,
                    'typeLabel' => $d->type->label(),
                    'label' => $d->label,
                    'originalName' => $d->original_name,
                    'sizeBytes' => $d->size_bytes,
                    'isImage' => $d->isImage(),
                    'status' => $d->status->value,
                    'statusLabel' => $d->status->label(),
                    'rejectionReason' => $d->rejection_reason,
                    'reviewerName' => $d->reviewer?->name,
                    'reviewedAt' => $d->reviewed_at?->toDateTimeString(),
                    'url' => URL::temporarySignedRoute(
                        'documents.show',
                        now()->addMinutes(15),
                        ['document' => $d->id],
                    ),
                ])->all(),
                'payment' => $payment === null ? null : [
                    'invoiceNumber' => $payment->invoice_number,
                    'status' => $payment->status->value,
                    'statusLabel' => $payment->status->label(),
                    'totalAmount' => $payment->total_amount,
                    'paidAt' => $payment->paid_at?->toDateTimeString(),
                ],
                'emailIssues' => $this->emailIssues($enrollment),
            ],
        ]);
    }

    /**
     * Email ke peserta yang memantul, dilaporkan spam, atau gagal dikirim.
     *
     * Tanpa ditampilkan di sini, pemberitahuan yang tidak sampai hanya
     * tercatat di basis data dan staf tetap mengira peserta sudah diberi
     * tahu — padahal alamatnya keliru dan harus dihubungi lewat telepon.
     *
     * @return list<array{purpose: string|null, statusLabel: string, reason: string|null, occurredAt: string|null}>
     */
    private function emailIssues(Enrollment $enrollment): array
    {
        $issues = EmailMessage::query()
            ->where('related_type', $enrollment->getMorphClass())
            ->where('related_id', $enrollment->getKey())
            ->needingAttention()
            ->latest()
            ->get()
            ->map(fn (EmailMessage $message): array => [
                'purpose' => $message->purpose,
                'statusLabel' => $message->status->label(),
                'reason' => $message->bounce_reason,
                'occurredAt' => ($message->bounced_at ?? $message->complained_at ?? $message->created_at)
                    ?->toDateTimeString(),
            ])
            ->all();

        return array_values($issues);
    }

    /**
     * Memverifikasi pendaftaran setelah berkas dan pembayaran beres.
     */
    public function verify(Request $request, Enrollment $enrollment): RedirectResponse
    {
        if (! $enrollment->load('documents')->allDocumentsApproved()) {
            return back()->withErrors([
                'verify' => 'Seluruh berkas wajib harus disetujui sebelum pendaftaran diverifikasi.',
            ]);
        }

        try {
            $enrollment->transitionTo(EnrollmentStatus::Verified);
        } catch (LogicException $exception) {
            return back()->withErrors(['verify' => $exception->getMessage()]);
        }

        $enrollment->update([
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        EnrollmentVerified::dispatch($enrollment);

        $this->audit->record(
            action: 'enrollment.verified',
            subject: $enrollment,
            description: "Pendaftaran {$enrollment->registration_number} diverifikasi.",
            properties: ['registration_number' => $enrollment->registration_number],
        );

        return back()->with('success', 'Pendaftaran terverifikasi. Peserta dapat mengikuti pelatihan.');
    }

    public function cancel(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:250'],
        ], [], ['reason' => 'alasan pembatalan']);

        /*
         * Lewat mesin status, bukan update() langsung. Enrollment punya
         * daftar transisi yang sah justru untuk menolak lompatan yang
         * tidak masuk akal, dan update() langsung melewatinya: staf dapat
         * membatalkan pendaftaran yang sudah Selesai — peserta yang sudah
         * lulus dan memegang sertifikat. Sisi peserta sudah dijaga
         * EnrollmentPolicy::cancel; jalur admin tidak punya padanannya.
         */
        if (! $enrollment->status->canTransitionTo(EnrollmentStatus::Cancelled)) {
            return back()->withErrors([
                'reason' => "Pendaftaran berstatus {$enrollment->status->label()} tidak dapat dibatalkan.",
            ]);
        }

        $enrollment->update([
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['reason'],
        ]);

        $enrollment->transitionTo(EnrollmentStatus::Cancelled);

        $this->audit->record(
            action: 'enrollment.cancelled',
            subject: $enrollment,
            description: "Pendaftaran {$enrollment->registration_number} dibatalkan staf.",
            properties: [
                'registration_number' => $enrollment->registration_number,
                'reason' => $validated['reason'],
            ],
        );

        return back()->with('success', 'Pendaftaran dibatalkan dan kursinya dilepaskan.');
    }

    /**
     * Ekspor daftar peserta sebuah batch sebagai CSV.
     */
    public function export(Batch $batch): StreamedResponse
    {
        $rows = Enrollment::where('batch_id', $batch->id)
            ->occupyingSeat()
            ->with('participant.participantProfile')
            ->orderBy('registration_number')
            ->get();

        $filename = "peserta-{$batch->code}.csv";

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                throw new RuntimeException('Tidak dapat membuka aliran keluaran untuk ekspor CSV.');
            }

            // BOM agar Excel di Windows membaca karakter non-ASCII dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No. Pendaftaran', 'Nama', 'Email', 'Telepon', 'Perusahaan', 'Jabatan', 'Status']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->registration_number,
                    $row->participant->name,
                    $row->participant->email,
                    $row->participant->phone,
                    $row->participant->participantProfile?->company_name,
                    $row->participant->participantProfile?->job_title,
                    $row->status->label(),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
