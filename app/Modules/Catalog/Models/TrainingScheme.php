<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Concerns\HasLocalizedText;
use App\Modules\Catalog\Database\Factories\TrainingSchemeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Skema pelatihan & sertifikasi kompetensi. Inti katalog.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $slug
 * @property-read CertificationBody|null $certificationBody
 * @property array<int, string>|null $requirements
 * @property array<int, string>|null $learning_outcomes
 * @property array<int, string>|null $learning_outcomes_en
 * @property string|null $name_en
 * @property int|null $duration_hours
 * @property int|null $duration_days
 * @property bool $is_published
 */
#[Fillable([
    'training_field_id', 'code', 'name', 'name_en', 'slug', 'summary', 'summary_en',
    'description', 'target_audience', 'requirements', 'learning_outcomes', 'learning_outcomes_en', 'facilities',
    'duration_days', 'duration_hours', 'delivery_modes', 'certification_body_id',
    'certificate_validity_months', 'base_price', 'thumbnail_path', 'brochure_path',
    'is_featured', 'is_published', 'sort_order', 'meta_title', 'meta_description',
])]
class TrainingScheme extends Model
{
    /** @use HasFactory<TrainingSchemeFactory> */
    use HasFactory, HasLocalizedText, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'learning_outcomes' => 'array',
            'learning_outcomes_en' => 'array',
            'facilities' => 'array',
            'delivery_modes' => 'array',
            'base_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TrainingField, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(TrainingField::class, 'training_field_id');
    }

    /**
     * @return BelongsTo<CertificationBody, $this>
     */
    public function certificationBody(): BelongsTo
    {
        return $this->belongsTo(CertificationBody::class);
    }

    /**
     * @return HasMany<SchemeUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(SchemeUnit::class)->orderBy('sort_order');
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
