<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Modules\Enrollment\Actions\RecordAttendance;
use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Scheduling\Models\BatchSession;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;

class SessionController
{
    public function __construct(
        private readonly PrivateFileStorage $files,
        private readonly RecordAttendance $attendance,
    ) {}

    /**
     * Agenda, tautan meeting, dan materi sesi.
     */
    public function update(Request $request, BatchSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:5000'],
            'online_meeting_url' => ['nullable', 'url', 'max:255'],
            'material' => ['nullable', File::types(['pdf', 'ppt', 'pptx', 'doc', 'docx'])->max(25 * 1024)],
        ], [], [
            'description' => 'agenda sesi',
            'online_meeting_url' => 'tautan meeting',
            'material' => 'materi',
        ]);

        unset($validated['material']);

        if ($request->hasFile('material')) {
            $validated['material_path'] = $this->files->store(
                $request->file('material'),
                'sesi/materi',
            );
        }

        $session->update($validated);

        return back()->with('success', 'Sesi diperbarui.');
    }

    /**
     * Pencatatan kehadiran massal.
     */
    public function attendance(Request $request, BatchSession $session): RedirectResponse
    {
        $this->authorizeSession($request, $session);

        $validated = $request->validate([
            'attendance' => ['present', 'array'],
            'attendance.*.status' => ['required', new Enum(AttendanceStatus::class)],
            'attendance.*.note' => ['nullable', 'string', 'max:200'],
        ]);

        /** @var array<int, array{status: string, note?: string|null}> $rows */
        $rows = $validated['attendance'];

        $count = $this->attendance->bulk($session, $rows, $request->user());

        return back()->with('success', "Kehadiran {$count} peserta tercatat.");
    }

    /**
     * QR check-in sesi, dirender sebagai SVG.
     *
     * Isinya URL bertanda tangan yang kedaluwarsa di penghujung hari sesi.
     * Tanpa batas waktu, foto QR yang beredar tetap dapat dipakai berminggu
     * kemudian untuk mencatat kehadiran pada sesi yang sudah lewat.
     */
    public function qr(Request $request, BatchSession $session): HttpResponse
    {
        $this->authorizeSession($request, $session);

        /*
         * Sesi yang harinya sudah lewat tidak lagi punya QR yang sah.
         *
         * Sebelumnya gambarnya tetap dirender, lengkap dan meyakinkan,
         * atas tautan yang tanda tangannya sudah mati sejak tengah
         * malam. Mentor menampilkannya, peserta memindainya, dan yang
         * mereka dapat adalah 403 — satu-satunya pihak yang tahu
         * tautannya sudah kedaluwarsa adalah kode yang menolaknya.
         */
        abort_if(
            $session->session_date->endOfDay()->isPast(),
            410,
            'QR presensi sesi ini sudah kedaluwarsa. QR hanya berlaku sampai penghujung hari sesinya.',
        );

        $url = URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            $session->session_date->endOfDay(),
            ['session' => $session->getKey()],
        );

        $writer = new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd));

        return response($writer->writeString($url), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Materi sesi, disajikan dari penyimpanan privat.
     */
    public function material(Request $request, BatchSession $session): mixed
    {
        $this->authorizeSession($request, $session);

        abort_if($session->material_path === null, 404);

        return $this->files->stream($session->material_path, 'materi-'.$session->id);
    }

    private function authorizeSession(Request $request, BatchSession $session): void
    {
        $batch = $session->batch;

        abort_if($batch === null, 404);
        abort_unless($request->user()->can('manage', $batch), 403);
    }
}
