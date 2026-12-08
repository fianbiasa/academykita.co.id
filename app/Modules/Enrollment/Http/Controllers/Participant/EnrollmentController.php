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
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Enrollment\Services\AttendanceSummary;
use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Inertia\Response;

class EnrollmentController
{
    public function __construct(
        private readonly PaymentCreator $payments,
        private readonly AttendanceSummary $attendance,
        private readonly ActivityRecorder $audit,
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
                    /*
                     * Tautan grupnya hanya ikut terkirim bagi yang
                     * sudah membayar. Mengirimnya ke seluruh peserta
                     * lalu menyembunyikannya di React berarti tautannya
                     * tetap terbaca siapa pun yang membuka respons
                     * Inertia — termasuk pendaftar yang batal bayar.
                     */
                    'whatsappGroupUrl' => $enrollment->berhakTautanGrupWhatsApp()
                        ? $enrollment->batch->whatsapp_group_url
                        : null,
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
                /*
                 * Keputusannya diambil policy, bukan ditulis ulang di
                 * peramban. Syarat yang disalin ke React akan berbeda
                 * pelan-pelan dari yang dijaga server — dan itulah yang
                 * sudah terjadi: tombolnya disembunyikan tepat pada
                 * status `verified` dan ditampilkan saat pelatihan
                 * sedang berjalan, persis terbalik dari maksudnya.
                 */
                'canCancel' => $request->user()->can('cancel', $enrollment),
                /*
                 * Dipakai untuk memberi tahu peserta lunas ke mana ia
                 * harus meminta. Menyembunyikan tombolnya saja membuat
                 * layarnya diam, dan peserta menyimpulkan tidak ada
                 * jalan membatalkan sama sekali.
                 */
                'cancelNeedsStaff' => ! $enrollment->status->isUnpaid()
                    && ! $enrollment->status->isFinal(),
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

        /*
         * Berkas TIDAK lagi menghalangi pembayaran.
         *
         * Dulu tombol ini menolak siapa pun yang belum mengunggah KTP,
         * ijazah, dan pas foto — titik peserta paling banyak berhenti,
         * apalagi dari ponsel. Pagarnya tidak hilang, hanya pindah ke
         * tempat yang memang menuntutnya: transisi Paid → Verified tetap
         * menolak pendaftaran yang berkasnya belum disetujui, sehingga
         * tidak ada peserta yang lolos ke pelatihan tanpa berkas.
         */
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
            'cancelled_at' => now(),
            'cancellation_reason' => $request->string('reason')->toString() ?: 'Dibatalkan peserta.',
        ]);

        /*
         * Lewat mesin status, bukan update() langsung.
         *
         * Jalur staf sudah lama melakukannya, dengan alasan yang
         * tertulis di sana; jalur ini justru mengerjakan persis yang
         * dilarang alasan itu, dan menulis `cancelled` ke kolom status
         * tanpa pernah menanyakan apakah langkahnya sah.
         */
        $enrollment->transitionTo(EnrollmentStatus::Cancelled);

        /*
         * Dicatat. Pembatalan tidak dapat ditarik kembali oleh siapa
         * pun, dan sebelumnya tidak meninggalkan satu baris pun —
         * sehingga peserta yang menyangkal pernah menekannya tidak
         * dapat dibantah, dan staf tidak punya apa pun untuk dibaca.
         */
        $this->audit->record(
            action: 'enrollment.cancelled',
            subject: $enrollment,
            description: "Pendaftaran {$enrollment->registration_number} dibatalkan peserta.",
            properties: [
                'registration_number' => $enrollment->registration_number,
                'reason' => $enrollment->cancellation_reason,
            ],
        );

        return to_route('peserta.enrollments.index')
            ->with('success', 'Pendaftaran dibatalkan. Kursi Anda dilepaskan kembali.');
    }
}
