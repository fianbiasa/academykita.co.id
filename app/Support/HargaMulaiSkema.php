<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Support;

use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;

/**
 * Harga terendah di antara batch sebuah skema yang masih terjadwal.
 *
 * Yang ditampilkan di katalog adalah harga yang benar-benar dapat
 * dibayar hari ini, bukan `training_schemes.base_price`. Keduanya tidak
 * pernah terhubung: base_price adalah angka acuan yang diketik sekali
 * dan jarang disentuh lagi, sementara yang ditagih selalu
 * `batches.price`. Memasang base_price di kartu katalog berarti
 * menjanjikan angka yang tidak ada batch-nya — dan pengunjung baru
 * mengetahuinya setelah membuka halaman skema.
 *
 * Tanpa batch terjadwal, tidak ada angka yang jujur untuk ditampilkan.
 * Yang tampil adalah ajakan menghubungi KITA.
 *
 * Tinggal di composition root: menghitungnya menuntut Catalog membaca
 * Scheduling, sementara Scheduling sudah bergantung pada Catalog —
 * dependensi melingkar yang tidak boleh terjadi.
 */
class HargaMulaiSkema
{
    /**
     * Harga mulai per id skema. Skema tanpa batch terjadwal tidak muncul
     * sama sekali di hasilnya.
     *
     * @param  list<int>  $skemaIds
     * @return array<int, int>
     */
    public function untuk(array $skemaIds): array
    {
        if ($skemaIds === []) {
            return [];
        }

        $batch = Batch::query()
            ->whereIn('training_scheme_id', $skemaIds)
            /*
             * Batch privat milik satu perusahaan tidak pernah menjadi
             * harga etalase. Harganya hasil negosiasi in-house, dan
             * biasanya jauh di bawah harga publik.
             */
            ->whereNull('company_id')
            ->where('status', BatchStatus::Open->value)
            // Yang sudah lewat tidak dapat didaftari, berapa pun harganya.
            ->where('end_date', '>=', today()->toDateString())
            ->where(fn ($q) => $q
                ->whereNull('registration_opens_at')
                ->orWhere('registration_opens_at', '<=', now()))
            /*
             * endOfDay di sisi PHP tidak dapat dipakai di dalam kueri,
             * jadi batasnya digeser ke awal hari berikutnya — sama
             * perilakunya dengan Batch::acceptsRegistration(), yang
             * menghormati sepanjang hari terakhir yang dijanjikan.
             */
            ->where(fn ($q) => $q
                ->whereNull('registration_closes_at')
                ->orWhere('registration_closes_at', '>=', today()->toDateString()))
            ->get(['training_scheme_id', 'price', 'early_bird_price', 'early_bird_until']);

        $termurah = [];

        foreach ($batch as $satu) {
            /*
             * Harga early bird ikut diperhitungkan. Yang dijanjikan
             * "mulai Rp X" harus angka yang benar-benar dibayar peserta
             * yang mendaftar hari ini.
             */
            $harga = (int) round((float) $satu->effectivePrice());
            $skema = (int) $satu->training_scheme_id;

            if (! isset($termurah[$skema]) || $harga < $termurah[$skema]) {
                $termurah[$skema] = $harga;
            }
        }

        return $termurah;
    }
}
