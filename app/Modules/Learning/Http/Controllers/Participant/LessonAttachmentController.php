<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Participant;

use App\Modules\Learning\Models\Lesson;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan lampiran pelajaran dari penyimpanan privat.
 *
 * Berkasnya tidak berada di direktori publik, sehingga satu-satunya jalan
 * mengambilnya adalah lewat sini — dan di sini izinnya diperiksa.
 */
class LessonAttachmentController
{
    public function __construct(private readonly PrivateFileStorage $files) {}

    public function __invoke(Request $request, Lesson $lesson): StreamedResponse
    {
        abort_unless($request->user()->can('view', $lesson), 403);
        abort_if($lesson->attachment_path === null, 404);

        return $this->files->stream(
            $lesson->attachment_path,
            Str::slug($lesson->title).'.pdf',
        );
    }
}
