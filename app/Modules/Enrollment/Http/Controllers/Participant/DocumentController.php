<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Participant;

use App\Modules\Enrollment\Actions\UploadEnrollmentDocument;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Http\Requests\UploadDocumentRequest;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DocumentController
{
    public function __construct(
        private readonly UploadEnrollmentDocument $uploader,
        private readonly PrivateFileStorage $storage,
    ) {}

    public function store(UploadDocumentRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $this->uploader->handle(
            $enrollment,
            DocumentType::from($request->validated('type')),
            $request->file('file'),
            $request->validated('label'),
        );

        return back()->with('success', 'Berkas berhasil diunggah dan menunggu tinjauan staf.');
    }

    public function destroy(EnrollmentDocument $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $this->storage->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Berkas dihapus.');
    }
}
