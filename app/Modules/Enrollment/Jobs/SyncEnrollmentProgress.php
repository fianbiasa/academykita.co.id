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
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Memajukan status pendaftaran mengikuti tanggal batchnya.
 *
 * Tabel transisi sudah lama mendefinisikan `verified → active →
 * completed`, tetapi tidak ada satu pun aksi di aplikasi yang
 * menjalankan keduanya: area kerja hanya punya Verifikasi dan
 * Batalkan. Akibatnya setiap pendaftaran berhenti di `verified`
 * selamanya — peserta yang pelatihannya berakhir enam bulan lalu masih
 * terbaca "Terverifikasi" di dasbornya sendiri, dan laporan kelulusan
 * yang menghitung `completed` selalu nol.
 *
 * Dikerjakan terjadwal, bukan oleh tombol. Satu batch berisi 20-40
 * orang; menandai satu per satu adalah pekerjaan yang tidak akan
 * dikerjakan siapa pun, dan yang tidak dikerjakan akan tetap salah.
 *
 * Tinggal di modul Enrollment, bukan Scheduling, karena peta
 * ketergantungan melarang Scheduling mengetahui adanya pendaftaran.
 * Arahnya satu: Enrollment yang membaca jadwal batch.
 *
 * `completed` di sini berarti masa pelatihannya sudah lewat, BUKAN
 * bahwa pesertanya lulus. Kelayakan sertifikat diperiksa terpisah —
 * kehadiran, asesmen, dan kelas online — dan tidak satu pun dari
 * ketiganya dibaca di sini.
 */
class SyncEnrollmentProgress implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @return array{berjalan: int, selesai: int}
     */
    public function handle(): array
    {
        $hariIni = today()->toDateString();

        /*
         * Batch yang dibatalkan sengaja tidak ikut. Pesertanya memang
         * tidak menjalani apa pun, dan menandainya "Selesai" berarti
         * laporan kelulusan menghitung pelatihan yang tidak pernah
         * terjadi.
         */
        $sudahMulai = Batch::query()
            ->whereNot('status', 'cancelled')
            /*
             * whereDate: di SQLite kolomnya tersimpan sebagai
             * "2026-12-02 00:00:00", sehingga perbandingan string biasa
             * melewatkan batch yang mulai hari itu juga.
             */
            ->whereDate('start_date', '<=', $hariIni)
            ->pluck('id');

        $sudahSelesai = Batch::query()
            ->whereNot('status', 'cancelled')
            ->whereDate('end_date', '<', $hariIni)
            ->pluck('id');

        $berjalan = 0;
        $selesai = 0;

        /*
         * Dua langkah, bukan satu lompatan ke `completed`. Transisinya
         * memang `verified → active → completed`, dan melompatinya
         * berarti memakai transisi yang tabelnya sendiri melarang.
         * Pendaftaran pada batch yang sudah berakhir karenanya melewati
         * `active` lebih dulu di sini — satu kali, dalam permintaan
         * yang sama.
         */
        Enrollment::query()
            ->whereIn('batch_id', $sudahMulai)
            ->where('status', EnrollmentStatus::Verified->value)
            ->chunkById(200, function ($pendaftaran) use (&$berjalan): void {
                foreach ($pendaftaran as $satu) {
                    DB::transaction(function () use ($satu, &$berjalan): void {
                        $satu->transitionTo(EnrollmentStatus::Active);
                        $berjalan++;
                    });
                }
            });

        Enrollment::query()
            ->whereIn('batch_id', $sudahSelesai)
            ->where('status', EnrollmentStatus::Active->value)
            ->chunkById(200, function ($pendaftaran) use (&$selesai): void {
                foreach ($pendaftaran as $satu) {
                    DB::transaction(function () use ($satu, &$selesai): void {
                        $satu->transitionTo(EnrollmentStatus::Completed);
                        $selesai++;
                    });
                }
            });

        return ['berjalan' => $berjalan, 'selesai' => $selesai];
    }
}
