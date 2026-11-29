<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Participant;

use App\Modules\Enrollment\Actions\RecordAttendance;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Check-in mandiri peserta lewat pemindaian QR sesi.
 *
 * Route-nya bertanda tangan dan kedaluwarsa di penghujung hari sesi, jadi
 * foto QR yang beredar tidak bisa dipakai lagi esok harinya. Yang masih
 * perlu dijaga di sini adalah peserta mana yang memindainya: tanda tangan
 * membuktikan QR-nya asli, bukan siapa yang memegangnya.
 */
class SessionCheckInController
{
    public function __construct(private readonly RecordAttendance $attendance) {}

    public function __invoke(Request $request, BatchSession $session): RedirectResponse
    {
        $enrollment = Enrollment::query()
            ->where('batch_id', $session->batch_id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
            ])
            ->first();

        if ($enrollment === null) {
            return to_route('peserta.enrollments.index')->withErrors([
                'checkin' => 'Anda tidak terdaftar sebagai peserta pada sesi ini.',
            ]);
        }

        $this->attendance->checkIn($session, $enrollment);

        return to_route('peserta.enrollments.index')
            ->with('success', "Kehadiran Anda pada sesi \"{$session->title}\" tercatat.");
    }
}
