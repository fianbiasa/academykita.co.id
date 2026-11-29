<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Jobs;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\OperationalMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Mengingatkan peserta menjelang pelatihannya dimulai.
 *
 * Tinggal di modul Enrollment, bukan Scheduling, karena peta ketergantungan
 * melarang Scheduling mengetahui adanya pendaftaran. Arahnya satu arah:
 * Enrollment yang membaca jadwal batch.
 *
 * Hanya pendaftaran yang sudah diverifikasi yang diingatkan. Peserta yang
 * berkasnya belum lengkap atau belum membayar punya urusan lebih mendesak,
 * dan pengingat jadwal justru menyesatkan.
 */
class SendBatchStartReminders implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Tiga hari memberi peserta waktu mengurus izin kerja dan perjalanan,
     * tanpa terlalu jauh sehingga terlupakan lagi.
     */
    public const LEAD_DAYS = 3;

    public function handle(OperationalMail $mail): int
    {
        $sent = 0;

        Enrollment::query()
            ->with(['participant', 'batch.scheme'])
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
            ])
            ->whereNull('batch_reminder_sent_at')
            ->whereHas('batch', function (Builder $query): void {
                $query->whereDate('start_date', '>=', now()->toDateString())
                    ->whereDate('start_date', '<=', now()->addDays(self::LEAD_DAYS)->toDateString());
            })
            ->each(function (Enrollment $enrollment) use ($mail, &$sent): void {
                $batch = $enrollment->batch;
                $participant = $enrollment->participant;

                // Penandanya ditulis lebih dulu: satu pengingat yang hilang
                // lebih ringan akibatnya daripada peserta yang menerima
                // email sama setiap kali penjadwal berdetak.
                $enrollment->forceFill(['batch_reminder_sent_at' => now()])->save();

                $mail->queue(
                    to: $participant->email,
                    subject: "Pelatihan {$batch->scheme->name} dimulai {$batch->start_date->translatedFormat('j F')}",
                    heading: 'Pelatihan Anda segera dimulai',
                    view: 'emails.batch-starting',
                    data: [
                        'participantName' => $participant->name,
                        'schemeName' => $batch->scheme->name,
                        'batchCode' => $batch->code,
                        'startDate' => $batch->start_date->translatedFormat('l, j F Y'),
                        'endDate' => $batch->end_date->translatedFormat('l, j F Y'),
                        'location' => $batch->location_name ?: 'Akan diinformasikan',
                    ],
                    actionUrl: route('peserta.enrollments.show', $enrollment),
                    actionLabel: 'Lihat Detail Pelatihan',
                    idempotencyKey: "batch-start-{$enrollment->id}",
                    purpose: 'batch.starting',
                    related: $enrollment,
                );

                $sent++;
            });

        return $sent;
    }
}
