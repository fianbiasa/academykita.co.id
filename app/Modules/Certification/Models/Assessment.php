<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Models;

use App\Modules\Certification\Database\Factories\AssessmentFactory;
use App\Modules\Certification\Enums\AssessmentMethod;
use App\Modules\Certification\Enums\AssessmentResult;
use App\Modules\Certification\Enums\AssessmentType;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uji kompetensi seorang peserta.
 *
 * @property int $id
 * @property AssessmentType $type
 * @property AssessmentMethod $method
 * @property AssessmentResult $result
 * @property CarbonInterface|null $conducted_at
 * @property CarbonInterface|null $recommended_at
 */
#[Fillable([
    'enrollment_id', 'assessor_id', 'type', 'scheduled_at', 'conducted_at',
    'method', 'result', 'score', 'notes', 'lsp_name',
    'lsp_registration_number', 'recommended_at',
])]
class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssessmentType::class,
            'method' => AssessmentMethod::class,
            'result' => AssessmentResult::class,
            'scheduled_at' => 'datetime',
            'conducted_at' => 'datetime',
            'recommended_at' => 'datetime',
            'score' => 'decimal:2',
        ];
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
    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id')->withTrashed();
    }

    /**
     * Asesmen yang menyatakan peserta kompeten.
     *
     * Pra-asesmen dikecualikan: ia hanya memastikan kesiapan, bukan
     * menetapkan kompetensi.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function competent(Builder $query): void
    {
        $query->where('result', AssessmentResult::Kompeten->value)
            ->whereIn('type', [
                AssessmentType::Asesmen->value,
                AssessmentType::AsesmenUlang->value,
            ]);
    }
}
