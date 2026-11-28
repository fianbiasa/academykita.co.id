<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Admin;

use App\Modules\Enrollment\Events\DocumentReviewed;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Response;

/**
 * Antrean peninjauan berkas persyaratan peserta.
 */
class DocumentReviewController
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: ReviewStatus::Pending->value;

        return inertia('admin/documents/index', [
            'documents' => EnrollmentDocument::query()
                ->where('status', $status)
                ->with(['enrollment.participant:id,name,email', 'enrollment.batch:id,code', 'reviewer:id,name'])
                ->oldest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (EnrollmentDocument $d): array => [
                    'id' => $d->id,
                    'registrationNumber' => $d->enrollment->registration_number,
                    'participantName' => $d->enrollment->participant->name,
                    'batchCode' => $d->enrollment->batch->code,
                    'typeLabel' => $d->type->label(),
                    'label' => $d->label,
                    'originalName' => $d->original_name,
                    'sizeBytes' => $d->size_bytes,
                    'isImage' => $d->isImage(),
                    'status' => $d->status->value,
                    'statusLabel' => $d->status->label(),
                    'rejectionReason' => $d->rejection_reason,
                    'reviewerName' => $d->reviewer?->name,
                    'uploadedAt' => $d->created_at?->toDateTimeString(),
                    'url' => URL::temporarySignedRoute(
                        'documents.show',
                        now()->addMinutes(15),
                        ['document' => $d->id],
                    ),
                ]),
            'statuses' => array_map(
                fn (ReviewStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                ReviewStatus::cases(),
            ),
            'filters' => ['status' => $status],
            'pendingCount' => EnrollmentDocument::where('status', ReviewStatus::Pending->value)->count(),
        ]);
    }

    public function approve(Request $request, EnrollmentDocument $document): RedirectResponse
    {
        $document->update([
            'status' => ReviewStatus::Approved,
            'rejection_reason' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        DocumentReviewed::dispatch($document, approved: true);

        return back()->with('success', 'Berkas disetujui.');
    }

    public function reject(Request $request, EnrollmentDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:250'],
        ], [], ['reason' => 'alasan penolakan']);

        $document->update([
            'status' => ReviewStatus::Rejected,
            'rejection_reason' => $validated['reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        DocumentReviewed::dispatch($document, approved: false);

        return back()->with('success', 'Berkas ditolak. Peserta dapat mengunggah ulang.');
    }
}
