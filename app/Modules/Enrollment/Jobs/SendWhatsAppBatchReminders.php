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
use App\Modules\Platform\Jobs\SendWhatsApp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Pengingat terakhir lewat WhatsApp, sehari sebelum pelatihan dimulai.
 *
 * Melengkapi pengingat email H-3, bukan menggantikannya. Keduanya punya
 * maksud yang berbeda: yang H-3 memberi waktu mengurus izin kerja dan
 * perjalanan, yang ini mengingatkan orang yang sudah terlanjur sibuk
 * bahwa besok ia harus berangkat.
 *
 * Lewat WhatsApp karena email H-3 bisa tenggelam di kotak masuk selama
 * tiga hari; pesan WhatsApp sehari sebelumnya dibaca.
 */
class SendWhatsAppBatchReminders implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Sehari sebelumnya, sesuai permintaan: pengingat minimal 24 jam
     * sebelum mulai.
     */
    public const LEAD_DAYS = 1;

    public function handle(): int
    {
        $terkirim = 0;

        Enrollment::query()
            ->with(['participant', 'batch.scheme'])
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
            ])
            ->whereNull('wa_reminder_sent_at')
            /*
             * Peserta tanpa nomor dilewati tanpa ditandai. Nomor kini
             * wajib bagi pendaftar baru, tetapi akun lama baru
             * mengisinya saat membuka area pesertanya — dan kalau
             * penandanya ikut ditulis sekarang, ia tidak akan pernah
             * menerima pengingat apa pun setelah nomornya terisi.
             */
            ->whereHas('participant', fn (Builder $q) => $q->whereNotNull('phone'))
            ->whereHas('batch', function (Builder $query): void {
                $query->whereDate('start_date', '>=', now()->toDateString())
                    ->whereDate('start_date', '<=', now()->addDays(self::LEAD_DAYS)->toDateString());
            })
            ->each(function (Enrollment $enrollment) use (&$terkirim): void {
                $batch = $enrollment->batch;
                $peserta = $enrollment->participant;

                // Penandanya ditulis lebih dulu, alasan yang sama seperti
                // pengingat email: satu pengingat yang hilang lebih ringan
                // akibatnya daripada peserta yang menerima pesan sama
                // setiap kali penjadwal berdetak.
                $enrollment->forceFill(['wa_reminder_sent_at' => now()])->save();

                $lokasi = $batch->location_name ?: 'Akan diinformasikan';

                SendWhatsApp::dispatch(
                    to: (string) $peserta->phone,
                    text: "Halo {$peserta->name}, pengingat dari KITA.\n\n"
                        ."Pelatihan *{$batch->scheme->name}* ({$batch->code}) dimulai "
                        .'BESOK, '.$batch->start_date->translatedFormat('l j F Y').".\n"
                        ."Lokasi: {$lokasi}\n\n"
                        .'Mohon hadir tepat waktu dan membawa identitas diri. '
                        .'Sampai jumpa besok.',
                    purpose: 'batch.reminder',
                    idempotencyKey: "batch-reminder-{$enrollment->id}",
                    relatedType: $enrollment->getMorphClass(),
                    relatedId: $enrollment->getKey(),
                );

                $terkirim++;
            });

        return $terkirim;
    }
}
