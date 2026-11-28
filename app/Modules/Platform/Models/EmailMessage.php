<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Models;

use App\Modules\Platform\Enums\EmailStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property string|null $message_id
 * @property string $to
 * @property string|null $purpose
 * @property EmailStatus $status
 * @property Carbon|null $delivered_at
 * @property Carbon|null $bounced_at
 * @property string|null $bounce_reason
 * @property Carbon|null $complained_at
 * @property Carbon|null $created_at
 */
#[Fillable([
    'message_id', 'to', 'subject', 'purpose', 'related_type', 'related_id',
    'status', 'delivered_at', 'bounced_at', 'bounce_reason', 'complained_at',
])]
class EmailMessage extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EmailStatus::class,
            'delivered_at' => 'datetime',
            'bounced_at' => 'datetime',
            'complained_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function needingAttention(Builder $query): void
    {
        $query->whereIn('status', [
            EmailStatus::Bounced->value,
            EmailStatus::Complained->value,
            EmailStatus::Failed->value,
        ]);
    }
}
