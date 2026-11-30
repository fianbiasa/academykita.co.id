<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Participant;

use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Contracts\EnrollmentCreator;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Enrollment\Services\AttendanceSummary;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Inertia\Response;
use Throwable;

class EnrollmentController
{
    public function __construct(
        private readonly EnrollmentCreator $creator,
        private readonly PaymentCreator $payments,
        private readonly AttendanceSummary $attendance,
    ) {}

    public function index(Request $request): Response
    {
        return inertia('participant/enrollments/index', [
            'enrollments' => Enrollment::query()
                ->where('user_id', $request->user()->id)
                ->with(['batch.scheme:id,name,slug'])
                ->latest()
                ->get()
                ->map(fn (Enrollment $enrollment): array => [
                    'registrationNumber' => $enrollment->registration_number,
                    'schemeName' => $enrollment->batch->scheme->name,
                    'batchCode' => $enrollment->batch->code,
                    'startDate' => $enrollment->batch->start_date->toDateString(),
                    'endDate' => $enrollment->batch->end_date->toDateString(),
                    'locationName' => $enrollment->batch->location_name,
                    'status' => $enrollment->status->value,
                    'statusLabel' => $enrollment->status->label(),
                    'totalAmount' => $enrollment->total_amount,
                ])
                ->all(),
        ]);
    }

    /**
     * Mendaftarkan peserta ke sebuah batch.
     *
     * Kegagalan kuota atau pendaftaran ganda dikembalikan sebagai pesan
     * yang dapat dibaca peserta, bukan halaman error 500.
     */
    public function store(Request $request, Batch $batch): RedirectResponse
    {
        try {
            $enrollment = $this->creator->create($batch, $request->user());
        } catch (Throwable $exception) {
            return back()->withErrors(['batch' => $exception->getMessage()]);
        }

        return to_route('peserta.enrollments.show', $enrollment)
            ->with('success', 'Pendaftaran dibuat. Lengkapi berkas persyaratan untuk melanjutkan.');
    }

    public function show(Request $request, Enrollment $enrollment): Response
    {
        Gate::authorize('view', $enrollment);

        $enrollment->load(['batch.scheme', 'batch.sessions.mentor:id,name', 'documents', 'attendances']);

        $attendanceBySession = $enrollment->attendances->keyBy('batch_session_id');

        $payment = Payment::where('payable_type', $enrollment->getMorphClass())
            ->where('payable_id', $enrollment->getKey())
            ->latest()
            ->first();

        return inertia('participant/enrollments/show', [
            'enrollment' => [
                'registrationNumber' => $enrollment->registration_number,
                'status' => $enrollment->status->value,
                'statusLabel' => $enrollment->status->label(),
                'price' => $enrollment->price,
                'discountAmount' => $enrollment->discount_amount,
                'totalAmount' => $enrollment->total_amount,
                'discountNote' => $enrollment->discount_note,
                'createdAt' => $enrollment->created_at?->toDateString(),
                'batch' => [
                    'code' => $enrollment->batch->code,
                    'schemeName' => $enrollment->batch->scheme->name,
                    'schemeSlug' => $enrollment->batch->scheme->slug,
                    'startDate' => $enrollment->batch->start_date->toDateString(),
                    'endDate' => $enrollment->batch->end_date->toDateString(),
                    'locationName' => $enrollment->batch->location_name,
                    'address' => $enrollment->batch->address,
                    'deliveryMode' => $enrollment->batch->delivery_mode->label(),
                ],
                /*
                 * Jadwal sesi beserta materi dan kehadiran. FITUR B6
                 * menjanjikan ketiganya terlihat peserta; sebelum ini hanya
                 * sisi mentor yang tersambung, sehingga materi yang sudah
                 * diunggah tidak pernah sampai ke siapa pun.
                 */
                'sessions' => $enrollment->batch->sessions->map(fn (BatchSession $session): array => [
                    'id' => $session->id,
                    'title' => $session->title,
                    'date' => $session->session_date->toDateString(),
                    'startTime' => $session->start_time,
                    'endTime' => $session->end_time,
                    'type' => $session->type->label(),
                    'mentorName' => $session->mentor?->name,
                    'room' => $session->room,
                    'onlineMeetingUrl' => $session->online_meeting_url,
                    'description' => $session->description,
                    'hasMaterial' => $session->material_path !== null,
                    'attendanceLabel' => $attendanceBySession->get($session->id)?->status->label(),
                ])->all(),
                'attendance' => $this->attendance->forEnrollment($enrollment),
                'documents' => $enrollment->documents
                    ->map(fn (EnrollmentDocument $doc): array => [
                        'id' => $doc->id,
                        'type' => $doc->type->value,
                        'typeLabel' => $doc->type->label(),
                        'label' => $doc->label,
                        'originalName' => $doc->original_name,
                        'sizeBytes' => $doc->size_bytes,
                        'status' => $doc->status->value,
                        'statusLabel' => $doc->status->label(),
                        'rejectionReason' => $doc->rejection_reason,
                        // URL berumur pendek, dibuat ulang setiap render.
                        'url' => URL::temporarySignedRoute(
                            'documents.show',
                            now()->addMinutes(15),
                            ['document' => $doc->id],
                        ),
                    ])
                    ->all(),
                'missingDocuments' => array_map(
                    fn (DocumentType $type): array => [
                        'type' => $type->value,
                        'label' => $type->label(),
                    ],
                    $enrollment->missingRequiredDocuments(),
                ),
                'documentsComplete' => $enrollment->hasCompleteDocuments(),
                'payment' => $payment === null ? null : [
                    'invoiceNumber' => $payment->invoice_number,
                    'status' => $payment->status->value,
                    'statusLabel' => $payment->status->label(),
                    'totalAmount' => $payment->total_amount,
                    'expiresAt' => $payment->expires_at?->toDateTimeString(),
                ],
            ],
            'documentTypes' => array_map(
                fn (DocumentType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                    'required' => $type->isRequired(),
                ],
                DocumentType::cases(),
            ),
        ]);
    }

    /**
     * Mengunci berkas dan membuat tagihan.
     */
    public function proceedToPayment(Request $request, Enrollment $enrollment): RedirectResponse
    {
        Gate::authorize('view', $enrollment);

        $enrollment->load('documents');

        if (! $enrollment->hasCompleteDocuments()) {
            return back()->withErrors([
                'documents' => 'Lengkapi seluruh berkas wajib sebelum melanjutkan ke pembayaran.',
            ]);
        }

        if ($enrollment->status === EnrollmentStatus::PendingDocuments) {
            $enrollment->transitionTo(EnrollmentStatus::PendingPayment);
        }

        /*
         * Objek Payment-nya dipakai, bukan dibuang. Route pembayaran
         * terikat pada nomor invoice; sebelumnya yang dikirim justru nomor
         * pendaftaran, sehingga peserta yang menekan "Lanjut ke
         * Pembayaran" mendarat di 404 dan tidak pernah melihat instruksi
         * transfernya — padahal tagihannya sudah terbit.
         */
        ['payment' => $payment] = $this->payments->handle(
            $enrollment,
            $request->user(),
            (float) $enrollment->total_amount,
        );

        return to_route('peserta.payments.show', $payment);
    }

    public function cancel(Request $request, Enrollment $enrollment): RedirectResponse
    {
        Gate::authorize('cancel', $enrollment);

        $enrollment->update([
            'status' => EnrollmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $request->string('reason')->toString() ?: 'Dibatalkan peserta.',
        ]);

        return to_route('peserta.enrollments.index')
            ->with('success', 'Pendaftaran dibatalkan. Kursi Anda dilepaskan kembali.');
    }
}
