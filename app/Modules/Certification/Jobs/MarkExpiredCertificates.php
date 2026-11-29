<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Jobs;

use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Menandai sertifikat yang masa berlakunya sudah lewat.
 *
 * Certificate::isValid() sudah memeriksa tanggalnya sendiri, sehingga
 * halaman verifikasi publik tetap benar walau pekerjaan ini terlambat
 * berjalan. Yang dikerjakan di sini adalah menyamakan kolom status dengan
 * kenyataan itu, supaya daftar dan laporan staf dapat menyaring lewat satu
 * kolom alih-alih menghitung tanggal baris demi baris.
 *
 * Sertifikat yang dicabut tidak ikut tersentuh: pencabutan adalah
 * keputusan manusia dan tidak boleh tertimpa kedaluwarsa otomatis.
 */
class MarkExpiredCertificates implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(): int
    {
        $expired = Certificate::query()
            ->where('status', CertificateStatus::Issued)
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<', now()->toDateString())
            ->update([
                'status' => CertificateStatus::Expired,
                'updated_at' => now(),
            ]);

        if ($expired > 0) {
            Log::info('Sertifikat kedaluwarsa ditandai.', ['jumlah' => $expired]);
        }

        return $expired;
    }
}
