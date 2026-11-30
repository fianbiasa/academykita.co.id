<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Models;

use App\Modules\Affiliate\Database\Factories\AffiliateClickFactory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pembukaan halaman lewat tautan rujukan.
 *
 * Tanpa `updated_at`: baris ini tidak pernah berubah setelah ditulis,
 * dan kolom yang selalu sama dengan `created_at` hanya memperbesar tabel
 * yang paling cepat tumbuh di antara tabel afiliasi.
 *
 * @property string $source
 * @property string $device
 * @property CarbonInterface $created_at
 */
#[Fillable(['affiliate_id', 'landing_path', 'source', 'device', 'visitor_hash'])]
class AffiliateClick extends Model
{
    /** @use HasFactory<AffiliateClickFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }
}
