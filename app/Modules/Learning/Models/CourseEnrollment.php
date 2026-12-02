<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Models;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Database\Factories\CourseEnrollmentFactory;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Akses seorang peserta ke sebuah kelas online.
 *
 * Kolom payment_id terisi hanya pada kelas yang dibeli langsung, dan
 * sengaja tetap tanpa relasi Eloquent. Yang membutuhkannya adalah
 * penelusuran staf ("akses ini dari tagihan mana"), bukan kode di modul
 * ini — dan relasi yang tak terpakai hanya memperlebar permukaan
 * ketergantungan Learning pada Billing.
 *
 * @property int $id
 * @property int $progress_percent
 * @property Carbon|null $access_expires_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
#[Fillable([
    'course_id', 'user_id', 'enrollment_id', 'payment_id', 'progress_percent',
    'access_expires_at', 'started_at', 'completed_at',
])]
class CourseEnrollment extends Model
{
    /** @use HasFactory<CourseEnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_expires_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Pendaftaran batch yang melahirkan akses ini, bila ada.
     *
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return HasMany<LessonProgress, $this>
     */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * Masa akses yang kosong berarti selamanya.
     */
    public function hasExpired(): bool
    {
        return $this->access_expires_at !== null && $this->access_expires_at->isPast();
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Akses yang masih berlaku.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('access_expires_at')
            ->orWhere('access_expires_at', '>', now()),
        );
    }
}
