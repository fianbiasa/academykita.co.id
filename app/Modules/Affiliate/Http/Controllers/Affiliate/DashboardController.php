<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Controllers\Affiliate;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliatePayout;
use App\Modules\Affiliate\Services\AffiliateStatistics;
use App\Modules\Affiliate\Services\CommissionableLabel;
use App\Modules\Affiliate\Services\CommissionRateResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman utama afiliat: tautan rujukan, saldo, dan riwayat komisi.
 *
 * Saldo dipecah menjadi tiga angka, bukan satu. Afiliat yang hanya
 * melihat "total komisi" akan mengira seluruhnya dapat ditarik hari ini,
 * lalu kecewa — dan menghubungi staf. Masa tahan harus terlihat sejak
 * awal, lengkap dengan tanggal matangnya.
 */
class DashboardController
{
    public function __construct(
        private readonly CommissionRateResolver $rates,
        private readonly AffiliateStatistics $statistics,
    ) {}

    public function __invoke(Request $request): Response
    {
        /** @var Affiliate $affiliate */
        $affiliate = $request->attributes->get('affiliate');

        $sums = AffiliateCommission::query()
            ->where('affiliate_id', $affiliate->id)
            ->selectRaw('status, sum(amount) as total, count(*) as jumlah')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $total = fn (CommissionStatus $status): string => (string) ($sums[$status->value]->total ?? 0);

        return inertia('affiliate/dashboard', [
            'affiliate' => [
                'code' => $affiliate->code,
                'businessName' => $affiliate->business_name,
                'status' => $affiliate->status->value,
                'statusLabel' => $affiliate->status->label(),
                'referralUrl' => route('home').'?ref='.$affiliate->code,
                'effectiveRate' => $this->rates->resolve($affiliate, null),
                'hasBankDetails' => $affiliate->bank_account_number !== null,
            ],
            'balance' => [
                'pending' => $total(CommissionStatus::Pending),
                'matured' => $affiliate->withdrawableBalance(),
                'paid' => $total(CommissionStatus::Paid),
                'cancelled' => $total(CommissionStatus::Cancelled),
                'minimum' => setting('affiliate.minimum_payout'),
                'holdDays' => setting('affiliate.hold_days'),
            ],
            /*
             * Statistik ditunda: afiliat yang hanya ingin menyalin
             * tautannya tidak perlu menunggu enam kueri agregat selesai.
             * Angkanya menyusul pada permintaan kedua.
             */
            'statistics' => Inertia::defer(
                fn (): array => $this->statistics->for($affiliate, (int) $request->integer('hari', 30)),
            ),
            'commissions' => AffiliateCommission::query()
                ->where('affiliate_id', $affiliate->id)
                ->with('commissionable')
                ->latest('id')
                ->paginate(15)
                ->through(fn (AffiliateCommission $commission): array => [
                    'id' => $commission->id,
                    'item' => CommissionableLabel::for($commission->commissionable) ?? 'Transaksi',
                    'baseAmount' => $commission->base_amount,
                    'rate' => $commission->rate,
                    'amount' => $commission->amount,
                    'status' => $commission->status->value,
                    'statusLabel' => $commission->status->label(),
                    'maturesAt' => $commission->matures_at->toDateString(),
                    'cancelledReason' => $commission->cancelled_reason,
                    'createdAt' => $commission->created_at?->toDateString(),
                ]),
            'payouts' => AffiliatePayout::query()
                ->where('affiliate_id', $affiliate->id)
                ->latest('requested_at')
                ->limit(10)
                ->get()
                ->map(fn (AffiliatePayout $payout): array => [
                    'reference' => $payout->reference,
                    'grossAmount' => $payout->gross_amount,
                    'taxAmount' => $payout->tax_amount,
                    'netAmount' => $payout->net_amount,
                    'status' => $payout->status->value,
                    'statusLabel' => $payout->status->label(),
                    'requestedAt' => $payout->requested_at->toDateString(),
                    'proofPath' => $payout->proof_path,
                ])
                ->all(),
        ]);
    }
}
