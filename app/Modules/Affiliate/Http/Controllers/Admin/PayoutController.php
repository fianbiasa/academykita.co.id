<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Controllers\Admin;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Enums\PayoutStatus;
use App\Modules\Affiliate\Models\AffiliatePayout;
use App\Modules\Affiliate\Services\CommissionableLabel;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Pencairan komisi: persetujuan, bukti transfer, dan penolakan.
 *
 * Tidak ada gateway pencairan — stafnya mentransfer sendiri lalu
 * mengunggah buktinya. Untuk volume sebesar ini, biaya dan kerumitan
 * gateway payout tidak sepadan dengan beberapa transfer per bulan.
 */
class PayoutController
{
    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AffiliatePayout::class);

        return inertia('admin/affiliates/payouts', [
            'payouts' => AffiliatePayout::query()
                ->with('affiliate.user:id,name')
                ->withCount('commissions')
                ->when(
                    $request->string('status')->toString(),
                    fn ($q, $status) => $q->where('status', $status),
                )
                ->latest('requested_at')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (AffiliatePayout $payout): array => [
                    'id' => $payout->id,
                    'reference' => $payout->reference,
                    'affiliateName' => $payout->affiliate?->user?->name,
                    'affiliateCode' => $payout->affiliate?->code,
                    'grossAmount' => $payout->gross_amount,
                    'taxAmount' => $payout->tax_amount,
                    'netAmount' => $payout->net_amount,
                    'status' => $payout->status->value,
                    'statusLabel' => $payout->status->label(),
                    'commissionsCount' => $payout->commissions_count,
                    'bankName' => $payout->bank_name,
                    'bankAccountHolder' => $payout->bank_account_holder,
                    /*
                     * Nomor rekening sengaja hanya dikirim pada layar
                     * detail, tidak di daftar: daftar pencairan sering
                     * dibuka sambil berbagi layar.
                     */
                    'requestedAt' => $payout->requested_at->toDateTimeString(),
                    'processedAt' => $payout->processed_at?->toDateTimeString(),
                    'proofPath' => $payout->proof_path,
                    'notes' => $payout->notes,
                ]),
            'filters' => ['status' => $request->string('status')->toString()],
            'statuses' => collect(PayoutStatus::cases())
                ->map(fn (PayoutStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->all(),
        ]);
    }

    public function show(AffiliatePayout $payout): Response
    {
        Gate::authorize('view', $payout);

        $payout->load(['affiliate.user:id,name,email', 'commissions.commissionable']);

        return inertia('admin/affiliates/payout-detail', [
            'payout' => [
                'id' => $payout->id,
                'reference' => $payout->reference,
                'affiliateName' => $payout->affiliate?->user?->name,
                'affiliateCode' => $payout->affiliate?->code,
                'grossAmount' => $payout->gross_amount,
                'taxAmount' => $payout->tax_amount,
                'netAmount' => $payout->net_amount,
                'status' => $payout->status->value,
                'statusLabel' => $payout->status->label(),
                'bankName' => $payout->bank_name,
                'bankAccountNumber' => $payout->bank_account_number,
                'bankAccountHolder' => $payout->bank_account_holder,
                'requestedAt' => $payout->requested_at->toDateTimeString(),
                'processedAt' => $payout->processed_at?->toDateTimeString(),
                'proofPath' => $payout->proof_path,
                'notes' => $payout->notes,
                'commissions' => $payout->commissions
                    ->map(fn ($commission): array => [
                        'id' => $commission->id,
                        'amount' => $commission->amount,
                        'baseAmount' => $commission->base_amount,
                        'rate' => $commission->rate,
                        'item' => CommissionableLabel::for($commission->commissionable),
                    ])
                    ->all(),
            ],
            'canProcess' => Gate::allows('process', AffiliatePayout::class),
        ]);
    }

    public function update(Request $request, AffiliatePayout $payout): RedirectResponse
    {
        Gate::authorize('process', AffiliatePayout::class);

        $data = $request->validate([
            'status' => ['required', Rule::in([PayoutStatus::Approved->value, PayoutStatus::Paid->value, PayoutStatus::Rejected->value])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proof' => [
                Rule::requiredIf(fn (): bool => $request->input('status') === PayoutStatus::Paid->value && $payout->proof_path === null),
                'image', 'mimes:jpg,jpeg,png,webp', 'max:3072',
            ],
        ], [
            'proof.required' => 'Bukti transfer wajib diunggah saat menandai pencairan sudah ditransfer.',
        ], [
            'status' => 'status',
            'notes' => 'catatan',
            'proof' => 'bukti transfer',
        ]);

        $status = PayoutStatus::from($data['status']);

        if (! $payout->status->isOpen()) {
            return back()->withErrors([
                'status' => 'Pencairan ini sudah selesai diproses dan tidak dapat diubah lagi.',
            ]);
        }

        $attributes = [
            'status' => $status,
            'notes' => $data['notes'] ?? $payout->notes,
            'processed_at' => now(),
            'processed_by' => $request->user()?->id,
        ];

        if ($request->hasFile('proof')) {
            $attributes['proof_path'] = $this->uploader->replace(
                $payout->proof_path,
                $request->file('proof'),
                'afiliasi/bukti',
            );
        }

        DB::transaction(function () use ($payout, $status, $attributes): void {
            $payout->update($attributes);

            if ($status === PayoutStatus::Paid) {
                $payout->commissions()->update([
                    'status' => CommissionStatus::Paid->value,
                    'updated_at' => now(),
                ]);
            }

            /*
             * Penolakan melepas komisinya kembali menjadi saldo siap
             * cair. Tanpa pelepasan ini, uang afiliat terkunci selamanya
             * di pengajuan yang ditolak — dan tidak ada layar mana pun
             * yang menunjukkan ke mana perginya.
             */
            if ($status === PayoutStatus::Rejected) {
                $payout->commissions()->update([
                    'affiliate_payout_id' => null,
                    'updated_at' => now(),
                ]);
            }
        });

        Log::warning('Pencairan komisi afiliasi diproses.', [
            'pencairan' => $payout->reference,
            'status' => $status->value,
            'nominal' => $payout->net_amount,
            'oleh' => $request->user()?->id,
        ]);

        return back()->with('success', 'Pencairan '.$payout->reference.' ditandai '.$status->label().'.');
    }
}
