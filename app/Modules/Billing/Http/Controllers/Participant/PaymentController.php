<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Http\Controllers\Participant;

use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\File;
use Inertia\Response;

class PaymentController
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly SubmitPaymentProof $submitProof,
    ) {}

    public function index(Request $request): Response
    {
        return inertia('participant/payments/index', [
            'payments' => Payment::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get()
                ->map(fn (Payment $payment): array => [
                    'invoiceNumber' => $payment->invoice_number,
                    'totalAmount' => $payment->total_amount,
                    'status' => $payment->status->value,
                    'statusLabel' => $payment->status->label(),
                    'providerLabel' => $payment->provider->label(),
                    'expiresAt' => $payment->expires_at?->toDateTimeString(),
                    'paidAt' => $payment->paid_at?->toDateTimeString(),
                    'createdAt' => $payment->created_at?->toDateString(),
                ])
                ->all(),
        ]);
    }

    public function show(Request $request, Payment $payment): Response
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $payment->load('proofs');

        return inertia('participant/payments/show', [
            'payment' => [
                'invoiceNumber' => $payment->invoice_number,
                'totalAmount' => $payment->total_amount,
                'status' => $payment->status->value,
                'statusLabel' => $payment->status->label(),
                'providerLabel' => $payment->provider->label(),
                'expiresAt' => $payment->expires_at?->toDateTimeString(),
                'paidAt' => $payment->paid_at?->toDateTimeString(),
                'isExpired' => $payment->isExpired(),
                // Kosong bila integrasi invoice belum dikonfigurasi atau
                // penerbitannya masih dalam antrean. Halaman pembayaran
                // tetap lengkap tanpa ini.
                'invoiceUrl' => $payment->external_invoice_url,
                'proofs' => $payment->proofs->map(fn ($proof): array => [
                    'id' => $proof->id,
                    'senderName' => $proof->sender_name,
                    'senderBank' => $proof->sender_bank,
                    'transferredAt' => $proof->transferred_at?->toDateString(),
                    'amount' => $proof->amount,
                    'status' => $proof->status->value,
                    'statusLabel' => $proof->status->label(),
                    'rejectionReason' => $proof->rejection_reason,
                    'url' => URL::temporarySignedRoute(
                        'payments.proof',
                        now()->addMinutes(15),
                        ['proof' => $proof->id],
                    ),
                ])->all(),
            ],
            'instruction' => $this->instruction($payment),
        ]);
    }

    public function storeProof(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_bank' => ['nullable', 'string', 'max:80'],
            'transferred_at' => ['nullable', 'date', 'before_or_equal:now'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'file' => ['required', File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(3 * 1024)],
        ], [], [
            'sender_name' => 'nama pengirim',
            'sender_bank' => 'bank pengirim',
            'transferred_at' => 'waktu transfer',
            'amount' => 'nominal',
            'file' => 'bukti transfer',
        ]);

        $this->submitProof->handle($payment, $request->file('file'), [
            'sender_name' => $validated['sender_name'],
            'sender_bank' => $validated['sender_bank'] ?? null,
            'transferred_at' => $validated['transferred_at'] ?? null,
            'amount' => isset($validated['amount']) ? (float) $validated['amount'] : null,
        ]);

        return back()->with(
            'success',
            'Bukti transfer diterima. Tim KITA memverifikasi dalam 1x24 jam kerja.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function instruction(Payment $payment): array
    {
        $instruction = $this->gateways->for($payment->provider)->createPayment($payment);

        return [
            'kind' => $instruction->kind,
            'details' => $instruction->details,
            'redirectUrl' => $instruction->redirectUrl,
            'qrisPayload' => $instruction->qrisPayload,
            'note' => $instruction->note,
        ];
    }
}
