<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Models;

use App\Modules\Affiliate\Database\Factories\AffiliateReferralFactory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Catatan bahwa sebuah transaksi lahir dari tautan seorang afiliat.
 *
 * Disimpan di tabel sendiri secara polimorfik, bukan sebagai kolom
 * `affiliate_id` di `enrollments` dan `event_registrations`: modul
 * Affiliate tidak boleh menancapkan kolom ke tabel milik modul lain.
 *
 * Atribusinya **last-click** dan ditetapkan sekali, pada saat transaksi
 * dibuat. Rujukan tidak berpindah tangan setelah itu, walau pengunjung
 * kemudian mengklik tautan afiliat lain.
 *
 * @property int $affiliate_id
 * @property string|null $landing_path
 * @property CarbonInterface $attributed_at
 */
#[Fillable(['affiliate_id', 'referrable_type', 'referrable_id', 'landing_path', 'attributed_at'])]
class AffiliateReferral extends Model
{
    /** @use HasFactory<AffiliateReferralFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['attributed_at' => 'datetime'];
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
    public function referrable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasOne<AffiliateCommission, $this>
     */
    public function commission(): HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }
}
