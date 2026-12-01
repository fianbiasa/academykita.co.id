<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Jobs;

use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Memajukan status batch mengikuti tanggalnya sendiri.
 *
 * `running` dan `completed` ada di enum sejak F0 tetapi tidak pernah
 * terpasang kecuali diketik staf satu per satu. Akibatnya batch yang
 * sudah berakhir berbulan-bulan lalu tetap berstatus "Pendaftaran
 * Dibuka": ia masih tampil di /jadwal, masih menjadi harga "mulai dari"
 * di katalog, dan — karena `acceptsRegistration()` hanya memeriksa
 * status Open beserta tanggal tutup pendaftaran — masih dapat didaftari
 * siapa pun bila kolom batas pendaftarannya dikosongkan.
 *
 * Yang tidak disentuh: `draft` dan `cancelled`. Keduanya keputusan
 * manusia, bukan akibat berlalunya tanggal.
 */
class SyncBatchStatus implements ShouldQueue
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
         * `closed` ikut dimajukan. Statusnya berarti pendaftaran sudah
         * ditutup lebih awal oleh staf, bukan bahwa batchnya batal —
         * dan ketika tanggalnya tiba, ia memang sedang berjalan.
         */
        /*
         * whereDate, bukan perbandingan string biasa.
         *
         * Di SQLite kolom tanggal tersimpan sebagai "2026-12-02
         * 00:00:00", sehingga `start_date <= '2026-12-02'` bernilai
         * SALAH untuk batch yang mulai hari itu juga — perbandingannya
         * leksikal, dan string yang lebih panjang dengan awalan sama
         * selalu lebih besar. MariaDB menyimpannya sebagai DATE murni
         * dan tidak terkena, jadi perbedaannya hanya muncul di tes dan
         * tidak pernah di produksi sampai seseorang membalik urutannya.
         */
        $berjalan = Batch::query()
            ->whereIn('status', [BatchStatus::Open->value, BatchStatus::Closed->value])
            ->whereDate('start_date', '<=', $hariIni)
            ->whereDate('end_date', '>=', $hariIni)
            ->update(['status' => BatchStatus::Running->value]);

        /*
         * Yang sudah berakhir ditandai selesai, termasuk yang masih
         * berstatus Open atau Closed karena tanggalnya terlewat
         * sekaligus — misalnya batch dua hari yang perintah ini tidak
         * sempat menyentuhnya saat sedang berjalan.
         */
        $selesai = Batch::query()
            ->whereIn('status', [
                BatchStatus::Open->value,
                BatchStatus::Closed->value,
                BatchStatus::Running->value,
            ])
            ->whereDate('end_date', '<', $hariIni)
            ->update(['status' => BatchStatus::Completed->value]);

        return ['berjalan' => $berjalan, 'selesai' => $selesai];
    }
}
