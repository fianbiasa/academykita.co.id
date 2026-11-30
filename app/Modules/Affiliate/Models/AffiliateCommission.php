<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Models;

use App\Modules\Affiliate\Database\Factories\AffiliateCommissionFactory;
use App\Modules\Affiliate\Enums\CommissionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Komisi atas satu transaksi yang dirujuk.
 *
 * Lahir dalam status Pending dengan tanggal matang di masa depan, bukan
 * langsung menjadi saldo. Pendaftaran masih bisa dibatalkan atau dananya
 * dikembalikan setelah dinyatakan lunas — tanpa masa tahan, KITA yang
 * menanggung selisihnya.
 *
 * Tarif dan nominalnya DISALIN ke baris ini, bukan dihitung ulang saat
 * dibaca. Tarif boleh berubah kapan saja; komisi yang sudah lahir tidak
 * boleh ikut berubah di belakang punggung afiliatnya.
 *
 * @property CommissionStatus $status
 * @property string $amount
 * @property CarbonInterface $matures_at
 */
#[Fillable([
    'affiliate_id', 'affiliate_referral_id', 'commissionable_type', 'commissionable_id',
    'base_amount', 'rate', 'amount', 'status', 'matures_at', 'cancelled_reason',
    'affiliate_payout_id',
])]
class AffiliateCommission extends Model
{
    /** @use HasFactory<AffiliateCommissionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CommissionStatus::class,
            'base_amount' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'matures_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return BelongsTo<AffiliateReferral, $this>
     */
    public function referral(): BelongsTo
    {
        return $this->belongsTo(AffiliateReferral::class, 'affiliate_referral_id');
    }

    /**
     * @return BelongsTo<AffiliatePayout, $this>
     */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(AffiliatePayout::class, 'affiliate_payout_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function commissionable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Komisi matang yang belum terikat pengajuan pencairan mana pun.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function withdrawable(Builder $query): void
    {
        $query->where('status', CommissionStatus::Matured->value)
            ->whereNull('affiliate_payout_id');
    }
}
