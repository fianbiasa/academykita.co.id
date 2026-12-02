<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Models;

use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Satu baris jejak audit.
 *
 * Baris di sini tidak pernah disunting maupun dihapus. Karena itu
 * modelnya hanya punya created_at, dan nama pelakunya disalin saat
 * pencatatan alih-alih dibaca ulang dari relasinya.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $actor_name
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $description
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 */
#[Fillable([
    'user_id', 'actor_name', 'action', 'subject_type', 'subject_id',
    'description', 'properties', 'ip_address', 'user_agent',
])]
class ActivityLog extends Model
{
    /**
     * Jejak audit tidak punya updated_at — barisnya tidak pernah berubah.
     */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function forAction(Builder $query, string $action): void
    {
        $query->where('action', $action);
    }
}
