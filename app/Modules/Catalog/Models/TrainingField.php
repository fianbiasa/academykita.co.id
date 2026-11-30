<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Concerns\HasLocalizedText;
use App\Modules\Catalog\Database\Factories\TrainingFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bidang unggulan pelatihan. Tiga baris sesuai Company Profile KITA.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_published
 */
#[Fillable(['name', 'name_en', 'slug', 'description', 'icon', 'sort_order', 'is_published'])]
class TrainingField extends Model
{
    /** @use HasFactory<TrainingFieldFactory> */
    use HasFactory, HasLocalizedText;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /**
     * @return HasMany<TrainingScheme, $this>
     */
    public function schemes(): HasMany
    {
        return $this->hasMany(TrainingScheme::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
