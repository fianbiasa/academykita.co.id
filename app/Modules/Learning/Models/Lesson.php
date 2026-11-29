<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Models;

use App\Modules\Learning\Database\Factories\LessonFactory;
use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\VideoProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu unit materi di dalam sebuah modul.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property LessonType $type
 * @property VideoProvider|null $video_provider
 * @property bool $is_preview
 * @property int $sort_order
 */
#[Fillable([
    'course_module_id', 'title', 'slug', 'type', 'content', 'video_provider',
    'video_url', 'video_path', 'attachment_path', 'external_url',
    'duration_seconds', 'is_preview', 'sort_order',
])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'video_provider' => VideoProvider::class,
            'is_preview' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CourseModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    /**
     * @return HasMany<LessonProgress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
