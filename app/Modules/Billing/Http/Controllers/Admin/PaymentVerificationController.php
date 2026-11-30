<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Http\Controllers\Admin;

use App\Modules\Billing\Actions\VerifyManualPayment;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Response;

/**
 * Antrean verifikasi pembayaran transfer manual.
 */
class PaymentVerificationController
{
    public function __construct(
        private readonly VerifyManualPayment $verifier,
        private readonly ActivityRecorder $audit,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: PaymentStatus::AwaitingVerification->value;

        return inertia('admin/payments/index', [
            'payments' => Payment::query()
                ->where('status', $status)
                ->with(['payer:id,name,email', 'proofs', 'verifier:id,name'])
                ->oldest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Payment $p): array => [
                    'invoiceNumber' => $p->invoice_number,
                    'payerName' => $p->payer?->name,
                    'payerEmail' => $p->payer?->email,
                    'totalAmount' => $p->total_amount,
                    'status' => $p->status->value,
                    'statusLabel' => $p->status->label(),
                    'providerLabel' => $p->provider->label(),
                    'createdAt' => $p->created_at?->toDateString(),
                    'paidAt' => $p->paid_at?->toDateTimeString(),
                    'verifierName' => $p->verifier?->name,
                    'proofs' => $p->proofs->map(fn (PaymentProof $proof): array => [
                        'id' => $proof->id,
                        'senderName' => $proof->sender_name,
                        'senderBank' => $proof->sender_bank,
                        'transferredAt' => $proof->transferred_at?->toDateTimeString(),
                        'amount' => $proof->amount,
                        'status' => $proof->status->value,
                        'statusLabel' => $proof->status->label(),
                        'rejectionReason' => $proof->rejection_reason,
                        // Nominal yang diklaim peserta dibandingkan dengan
                        // tagihan, agar selisih langsung terlihat staf.
                        'amountMatches' => $proof->amount !== null
                            && $p->amountMatches($proof->amount),
                        'url' => URL::temporarySignedRoute(
                            'payments.proof',
                            now()->addMinutes(15),
                            ['proof' => $proof->id],
                        ),
                    ])->all(),
                ]),
            'statuses' => array_map(
                fn (PaymentStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                PaymentStatus::cases(),
            ),
            'filters' => ['status' => $status],
            'awaitingCount' => Payment::where('status', PaymentStatus::AwaitingVerification->value)->count(),
        ]);
    }

    public function approve(Request $request, PaymentProof $proof): RedirectResponse
    {
        if ($proof->status === ReviewStatus::Approved) {
            return back()->withErrors(['proof' => 'Bukti transfer ini sudah disetujui.']);
        }

        $payment = $this->verifier->approve($proof, $request->user());

        $this->audit->record(
            action: 'payment.approved',
            subject: $payment,
            description: "Bukti transfer disetujui untuk tagihan {$payment->invoice_number}.",
            properties: [
                'invoice_number' => $payment->invoice_number,
                'total_amount' => $payment->total_amount,
                'proof_id' => $proof->getKey(),
            ],
        );

        return back()->with('success', 'Pembayaran dinyatakan lunas.');
    }

    public function reject(Request $request, PaymentProof $proof): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:250'],
        ], [], ['reason' => 'alasan penolakan']);

        $payment = $this->verifier->reject($proof, $request->user(), $validated['reason']);

        $this->audit->record(
            action: 'payment.rejected',
            subject: $payment,
            description: "Bukti transfer ditolak untuk tagihan {$payment->invoice_number}.",
            properties: [
                'invoice_number' => $payment->invoice_number,
                'proof_id' => $proof->getKey(),
                'reason' => $validated['reason'],
            ],
        );

        return back()->with('success', 'Bukti transfer ditolak. Peserta dapat mengunggah ulang.');
    }
}
