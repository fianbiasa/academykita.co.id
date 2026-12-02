<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Models;

use App\Modules\Affiliate\Database\Factories\AffiliatePayoutFactory;
use App\Modules\Affiliate\Enums\PayoutStatus;
use App\Modules\Shared\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu pengajuan pencairan komisi.
 *
 * Rekening disalin ke baris ini pada saat pengajuan, bukan dibaca dari
 * profil afiliat saat transfer dilakukan. Afiliat boleh mengganti
 * rekeningnya kapan saja, dan bukti transfer yang diunggah staf harus
 * cocok dengan rekening yang berlaku pada hari pengajuan — bukan dengan
 * rekening terbaru.
 *
 * @property PayoutStatus $status
 * @property CarbonInterface $requested_at
 * @property CarbonInterface|null $processed_at
 */
#[Fillable([
    'affiliate_id', 'reference', 'gross_amount', 'tax_amount', 'net_amount', 'status',
    'bank_name', 'bank_account_number', 'bank_account_holder',
    'proof_path', 'notes', 'requested_at', 'processed_at', 'processed_by',
])]
#[Hidden(['bank_account_number'])]
class AffiliatePayout extends Model
{
    /** @use HasFactory<AffiliatePayoutFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PayoutStatus::class,
            'gross_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'bank_account_number' => 'encrypted',
            'requested_at' => 'datetime',
            'processed_at' => 'datetime',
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
     * @return HasMany<AffiliateCommission, $this>
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class, 'affiliate_payout_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
