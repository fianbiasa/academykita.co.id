<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Models;

use App\Modules\Scheduling\Database\Factories\BatchSessionFactory;
use App\Modules\Scheduling\Enums\SessionType;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $session_date
 * @property SessionType $type
 */
#[Fillable([
    'batch_id', 'title', 'session_date', 'start_time', 'end_time', 'type',
    'mentor_id', 'room', 'online_meeting_url', 'material_path', 'description', 'sort_order',
])]
class BatchSession extends Model
{
    /** @use HasFactory<BatchSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'type' => SessionType::class,
        ];
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id')->withTrashed();
    }
}
