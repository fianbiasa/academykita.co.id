<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Models;

use App\Modules\Enrollment\Enums\AttendanceMethod;
use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property AttendanceStatus $status
 * @property AttendanceMethod $method
 * @property CarbonInterface|null $checked_in_at
 */
#[Fillable([
    'batch_session_id', 'enrollment_id', 'status', 'checked_in_at',
    'method', 'note', 'recorded_by',
])]
class Attendance extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'method' => AttendanceMethod::class,
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<BatchSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(BatchSession::class, 'batch_session_id');
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }
}
