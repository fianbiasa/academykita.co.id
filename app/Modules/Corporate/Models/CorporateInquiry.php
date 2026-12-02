<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Models;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Corporate\Database\Factories\CorporateInquiryFactory;
use App\Modules\Corporate\Enums\InquiryStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property InquiryStatus $status
 * @property Carbon|null $preferred_start_date
 * @property Carbon|null $handled_at
 */
#[Fillable([
    'company_id', 'company_name', 'contact_name', 'contact_email', 'contact_phone',
    'contact_position', 'training_scheme_id', 'participant_count', 'preferred_start_date',
    'preferred_location', 'delivery_mode', 'message', 'status', 'quoted_amount',
    'lost_reason', 'handled_by', 'handled_at',
])]
class CorporateInquiry extends Model
{
    /** @use HasFactory<CorporateInquiryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InquiryStatus::class,
            'delivery_mode' => DeliveryMode::class,
            'preferred_start_date' => 'date',
            'handled_at' => 'datetime',
            'quoted_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotIn('status', [InquiryStatus::Won->value, InquiryStatus::Lost->value]);
    }
}
