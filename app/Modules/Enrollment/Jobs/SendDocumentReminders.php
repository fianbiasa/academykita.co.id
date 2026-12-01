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
use App\Support\NomorWhatsApp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Mengingatkan peserta yang sudah membayar tetapi berkasnya belum lengkap.
 *
 * Berkas kini dikumpulkan setelah pembayaran — keputusan yang menghapus
 * titik peserta paling banyak berhenti, tetapi memindahkan risikonya ke
 * belakang: ada yang sudah membayar lalu lupa mengunggah KTP, ijazah, dan
 * pas fotonya. Staf tidak dapat memverifikasinya, dan tanpa pengingat hal
 * itu baru ketahuan ketika pelatihannya sudah dekat.
 *
 * Diam dulu beberapa hari. Peserta yang baru saja membayar sering masih
 * memindai berkasnya; mengingatkannya keesokan paginya terasa seperti
 * tagihan, bukan bantuan.
 */
class SendDocumentReminders implements ShouldQueue
{
    use Queueable;

    /**
     * Jeda sebelum pengingat pertama, dihitung sejak pendaftaran lunas.
     */
    public const JEDA_PERTAMA_HARI = 2;

    /**
     * Jarak antar pengingat berikutnya.
     */
    public const JEDA_ULANG_HARI = 5;

    /**
     * Batas pengingat per pendaftaran.
     *
     * Dua kali. Yang ketiga tidak lagi menolong siapa pun — yang belum
     * mengunggah setelah dua kali memang butuh dihubungi staf secara
     * langsung, bukan dikirimi pesan yang sama sekali lagi.
     */
    public const MAKS_PENGINGAT = 2;

    public function handle(): int
    {
        $terkirim = 0;

        Enrollment::query()
            ->with(['participant', 'batch.scheme', 'documents'])
            ->where('status', EnrollmentStatus::Paid)
            ->where('doc_reminder_count', '<', self::MAKS_PENGINGAT)
            /*
             * Peserta tanpa nomor dilewati tanpa ditandai: nomornya bisa
             * terisi nanti, dan kalau penandanya ikut ditulis sekarang ia
             * tidak akan pernah menerima pengingat apa pun setelah itu.
             */
            ->whereHas('participant', fn (Builder $q) => $q->whereNotNull('phone'))
            ->where(function (Builder $query): void {
                $query
                    ->where(function (Builder $pertama): void {
                        $pertama->whereNull('doc_reminder_at')
                            ->where('updated_at', '<=', now()->subDays(self::JEDA_PERTAMA_HARI));
                    })
                    ->orWhere('doc_reminder_at', '<=', now()->subDays(self::JEDA_ULANG_HARI));
            })
            ->each(function (Enrollment $enrollment) use (&$terkirim): void {
                // Berkasnya diperiksa di PHP, bukan di kueri: kelengkapan
                // ditentukan daftar jenis wajib yang tinggal di enum,
                // bukan di basis data.
                if ($enrollment->hasCompleteDocuments()) {
                    return;
                }

                $nomor = NomorWhatsApp::baku($enrollment->participant->phone);

                if ($nomor === null) {
                    return;
                }

                $keberapa = $enrollment->doc_reminder_count + 1;

                /*
                 * Penandanya ditulis LEBIH DULU. Satu pengingat yang
                 * hilang karena antreannya gagal lebih ringan akibatnya
                 * daripada peserta yang menerima pesan sama setiap kali
                 * penjadwal berdetak.
                 */
                $enrollment->forceFill([
                    'doc_reminder_count' => $keberapa,
                    'doc_reminder_at' => now(),
                ])->save();

                $kurang = $this->daftarKurang($enrollment);

                SendWhatsApp::dispatch(
                    to: $nomor,
                    text: "Halo {$enrollment->participant->name}, pembayaran Anda "
                        ."untuk *{$enrollment->batch->scheme->name}* sudah lunas. ✅\n\n"
                        ."Tinggal satu langkah lagi: unggah berkas persyaratan.\n"
                        ."Yang belum ada: *{$kurang}*\n\n"
                        .'Pendaftaran Anda baru dapat diverifikasi setelah berkas '
                        ."lengkap.\n\n"
                        .route('peserta.enrollments.show', $enrollment),
                    purpose: 'enrollment.documents',
                    idempotencyKey: "doc-reminder-{$enrollment->id}-{$keberapa}",
                    relatedType: $enrollment->getMorphClass(),
                    relatedId: $enrollment->getKey(),
                );

                $terkirim++;
            });

        return $terkirim;
    }

    /**
     * Menyebut berkas yang kurang, bukan sekadar "berkas belum lengkap".
     *
     * Peserta yang sudah mengunggah dua dari tiga tidak tahu mana yang
     * tertinggal, dan pesan yang menyuruhnya "melengkapi berkas" hanya
     * membuatnya membuka dashboard untuk mencari tahu.
     */
    private function daftarKurang(Enrollment $enrollment): string
    {
        $kurang = array_map(
            fn ($jenis): string => $jenis->label(),
            $enrollment->missingRequiredDocuments(),
        );

        return $kurang === [] ? 'berkas persyaratan' : implode(', ', $kurang);
    }
}
