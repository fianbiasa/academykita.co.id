<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Models;

use App\Modules\Enrollment\Database\Factories\EnrollmentDocumentFactory;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $enrollment_id
 * @property DocumentType $type
 * @property ReviewStatus $status
 * @property string $file_path
 * @property Carbon|null $reviewed_at
 */
#[Fillable([
    'enrollment_id', 'type', 'label', 'file_path', 'original_name', 'mime_type',
    'size_bytes', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
])]
// Path berkas tidak pernah dikirim ke klien. Akses hanya lewat route
// bertanda tangan agar lokasi penyimpanan tidak bisa ditebak.
#[Hidden(['file_path'])]
class EnrollmentDocument extends Model
{
    /** @use HasFactory<EnrollmentDocumentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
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
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
