<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Participant;

use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController
{
    public function __invoke(Request $request): Response
    {
        $userId = $request->user()->id;

        $enrollments = Enrollment::query()
            ->where('user_id', $userId)
            ->with('batch.scheme:id,name')
            ->latest()
            ->get();

        return inertia('participant/dashboard', [
            'stats' => [
                'active' => $enrollments
                    ->whereIn('status', [EnrollmentStatus::Verified, EnrollmentStatus::Active])
                    ->count(),
                'awaitingAction' => $enrollments
                    ->whereIn('status', [
                        EnrollmentStatus::PendingDocuments,
                        EnrollmentStatus::PendingPayment,
                    ])
                    ->count(),
                'completed' => $enrollments
                    ->where('status', EnrollmentStatus::Completed)
                    ->count(),
            ],
            // Hal yang menunggu tindakan peserta ditempatkan paling atas:
            // berkas belum lengkap atau tagihan belum dibayar.
            'actionItems' => $enrollments
                ->filter(fn (Enrollment $e): bool => in_array($e->status, [
                    EnrollmentStatus::PendingDocuments,
                    EnrollmentStatus::PendingPayment,
                ], true))
                ->map(fn (Enrollment $e): array => [
                    'registrationNumber' => $e->registration_number,
                    'schemeName' => $e->batch->scheme->name,
                    'status' => $e->status->value,
                    'statusLabel' => $e->status->label(),
                    'action' => $e->status === EnrollmentStatus::PendingDocuments
                        ? 'Lengkapi berkas persyaratan'
                        : 'Selesaikan pembayaran',
                ])
                ->values()
                ->all(),
            'upcoming' => $enrollments
                ->filter(fn (Enrollment $e): bool => ! $e->status->isFinal()
                    && $e->batch->start_date->isFuture())
                ->sortBy(fn (Enrollment $e) => $e->batch->start_date)
                ->take(3)
                ->map(fn (Enrollment $e): array => [
                    'registrationNumber' => $e->registration_number,
                    'schemeName' => $e->batch->scheme->name,
                    'startDate' => $e->batch->start_date->toDateString(),
                    'endDate' => $e->batch->end_date->toDateString(),
                    'locationName' => $e->batch->location_name,
                ])
                ->values()
                ->all(),
            'openPayments' => Payment::query()
                ->where('user_id', $userId)
                ->open()
                ->latest()
                ->get()
                ->map(fn (Payment $p): array => [
                    'invoiceNumber' => $p->invoice_number,
                    'totalAmount' => $p->total_amount,
                    'statusLabel' => $p->status->label(),
                    'status' => $p->status->value,
                    'expiresAt' => $p->expires_at?->toDateString(),
                ])
                ->all(),
        ]);
    }
}
