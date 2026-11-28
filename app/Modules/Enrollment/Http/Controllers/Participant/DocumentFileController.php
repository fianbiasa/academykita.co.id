<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Participant;

use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Satu-satunya jalan keluar berkas pribadi peserta.
 *
 * Dilindungi tiga lapis: URL bertanda tangan yang kedaluwarsa, autentikasi,
 * dan Policy per berkas. Menghapus salah satunya membuat pindaian KTP dapat
 * diunduh siapa pun yang memiliki tautannya.
 */
class DocumentFileController
{
    public function __construct(private readonly PrivateFileStorage $storage) {}

    public function __invoke(EnrollmentDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        abort_unless($this->storage->exists($document->file_path), 404);

        return $this->storage->stream($document->file_path, $document->original_name);
    }
}
