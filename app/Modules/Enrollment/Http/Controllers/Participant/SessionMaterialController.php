<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Controllers\Participant;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Materi sesi untuk peserta batch yang bersangkutan.
 *
 * Berkasnya berada di penyimpanan privat, sehingga satu-satunya jalan
 * mengambilnya adalah lewat sini — dan di sini kepesertaannya diperiksa.
 */
class SessionMaterialController
{
    public function __construct(private readonly PrivateFileStorage $files) {}

    public function __invoke(Request $request, BatchSession $session): StreamedResponse
    {
        abort_if($session->material_path === null, 404);

        $isParticipant = Enrollment::query()
            ->where('batch_id', $session->batch_id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
                EnrollmentStatus::Completed->value,
            ])
            ->exists();

        abort_unless($isParticipant, 403);

        return $this->files->stream($session->material_path, 'materi-'.$session->id);
    }
}
