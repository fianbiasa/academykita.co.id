<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Concerns;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Mengisi `Batch::$seats_taken`, yang tidak dapat diisi Batch sendiri.
 *
 * Batch::seatsLeft() membutuhkan jumlah kursi terpakai, tetapi angka itu
 * ada di tabel milik modul Enrollment — dan Scheduling tidak boleh
 * mengimpornya: Enrollment sudah bergantung pada Scheduling, sehingga
 * relasi Eloquent ke arah sebaliknya akan membuat grafik modulnya
 * melingkar.
 *
 * Karena itu Batch menerima angkanya dari luar, dan penyusunnya tinggal
 * di composition root — satu-satunya tempat yang boleh menyentuh kedua
 * modul sekaligus.
 *
 * Trait ini WAJIB dipakai setiap kali seatsLeft(), isFull(), atau
 * acceptsRegistration() akan dibaca. Tanpa itu `seats_taken` bernilai
 * null, seluruh batch tampak kosong, dan tombol "Daftar" mengundang
 * orang ke batch yang sudah penuh. Dijaga SisaKursiTest.
 */
trait CountsBatchSeats
{
    /**
     * Subquery jumlah kursi terpakai sebuah batch.
     *
     * Subquery, bukan withCount(): withCount menuntut relasi Eloquent
     * pada Batch, dan relasi itulah yang tidak boleh ada.
     *
     * @return Builder<Enrollment>
     */
    private function seatsTakenSubquery(): Builder
    {
        return Enrollment::query()
            ->selectRaw('count(*)')
            ->whereColumn('enrollments.batch_id', 'batches.id')
            ->occupyingSeat();
    }

    /**
     * @param  Builder<Batch>  $query
     * @return Builder<Batch>
     */
    protected function withSeatsTaken(Builder $query): Builder
    {
        return $query->addSelect(['seats_taken' => $this->seatsTakenSubquery()]);
    }

    /**
     * Mengisi jumlah kursi terpakai pada satu batch yang sudah terambil.
     */
    protected function loadSeatsTaken(Batch $batch): Batch
    {
        $batch->setAttribute('seats_taken', Enrollment::query()
            ->where('batch_id', $batch->getKey())
            ->occupyingSeat()
            ->count());

        return $batch;
    }
}
