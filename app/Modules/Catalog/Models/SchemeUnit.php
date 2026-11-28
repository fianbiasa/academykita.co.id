<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $code
 * @property string $title
 */
#[Fillable(['training_scheme_id', 'code', 'title', 'element_count', 'sort_order'])]
class SchemeUnit extends Model
{
    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }
}
