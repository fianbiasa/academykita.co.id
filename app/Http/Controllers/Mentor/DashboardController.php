<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Mentor\Concerns\AuthorizesTeaching;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController
{
    use AuthorizesTeaching;

    public function __invoke(Request $request): Response
    {
        $mentorId = $request->user()->id;

        $batchIds = Batch::query()
            ->whereHas('mentors', fn ($q) => $q->whereKey($mentorId))
            ->pluck('id');

        $sessions = BatchSession::query()
            ->whereIn('batch_id', $batchIds)
            ->whereBetween('session_date', [now()->toDateString(), now()->addWeek()->toDateString()])
            ->with('batch:id,code,title')
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        return inertia('mentor/dashboard', [
            'upcomingSessions' => $sessions->map(fn (BatchSession $s): array => [
                'id' => $s->id,
                'batchId' => $s->batch_id,
                'batchCode' => $s->batch?->code,
                'title' => $s->title,
                'date' => $s->session_date->toDateString(),
                'startTime' => $s->start_time,
                'isToday' => $s->session_date->isToday(),
            ])->all(),
            'batchCount' => $batchIds->count(),
            /*
             * Esai yang menunggu penilaian, dibatasi pada kelas yang
             * diampu mentor ini. Tanpa pembatasan itu angkanya menghitung
             * seluruh percobaan di sistem: mentor melihat "12 menunggu"
             * lalu membuka antrean yang kosong, dan jumlah pekerjaan
             * mentor lain ikut terbaca.
             */
            'awaitingGrading' => QuizAttempt::query()
                ->whereNotNull('submitted_at')
                ->whereHas('answers', fn ($q) => $q->whereNull('is_correct'))
                ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $this->taughtCourseIds($request->user())))
                ->count(),
        ]);
    }
}
