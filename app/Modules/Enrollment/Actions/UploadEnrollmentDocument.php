<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Actions;

use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadEnrollmentDocument
{
    public function __construct(private readonly PrivateFileStorage $storage) {}

    /**
     * Mengunggah satu berkas persyaratan.
     *
     * Mengunggah ulang jenis berkas yang sama menggantikan yang lama —
     * peserta yang berkasnya ditolak memperbaiki dengan mengunggah lagi,
     * bukan menumpuk banyak versi yang membingungkan peninjau.
     */
    public function handle(
        Enrollment $enrollment,
        DocumentType $type,
        UploadedFile $file,
        ?string $label = null,
    ): EnrollmentDocument {
        return DB::transaction(function () use ($enrollment, $type, $file, $label): EnrollmentDocument {
            $existing = $enrollment->documents()
                ->where('type', $type->value)
                ->when($type === DocumentType::Lainnya, fn ($q) => $q->where('label', $label))
                ->first();

            $path = $this->storage->store($file, "pendaftaran/{$enrollment->id}");

            $document = EnrollmentDocument::create([
                'enrollment_id' => $enrollment->getKey(),
                'type' => $type,
                'label' => $label,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize() ?: 0,
                'status' => ReviewStatus::Pending,
            ]);

            if ($existing !== null) {
                $this->storage->delete($existing->file_path);
                $existing->delete();
            }

            return $document;
        });
    }
}
