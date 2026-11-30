<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Models;

use App\Modules\Affiliate\Database\Factories\AffiliateCommissionRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Satu baris tarif komisi.
 *
 * Tabel ini menampung dua lapis sekaligus, dibedakan oleh `affiliate_id`:
 * kosong berarti tarif itu berlaku untuk SEMUA afiliat pada item tersebut
 * (misalnya "AK3U 12%"), terisi berarti tarif khusus satu afiliat untuk
 * satu item (misalnya "Budi pada AK3U 18%").
 *
 * Lapis ketiga — tarif khusus seorang afiliat untuk segala item — tidak
 * di sini melainkan di kolom `affiliates.commission_rate`, dan lapis
 * keempat adalah pengaturan global. Urutan lengkapnya ada di
 * CommissionRateResolver.
 *
 * @property string $rate
 * @property int|null $affiliate_id
 * @property string|null $commissionable_type
 * @property int|null $commissionable_id
 */
#[Fillable(['affiliate_id', 'commissionable_type', 'commissionable_id', 'rate'])]
class AffiliateCommissionRate extends Model
{
    /** @use HasFactory<AffiliateCommissionRateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['rate' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function commissionable(): MorphTo
    {
        return $this->morphTo();
    }
}
