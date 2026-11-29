<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Jobs;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificatePdfRenderer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Membuat berkas PDF sebuah sertifikat di latar belakang.
 *
 * Penerbitan massal satu batch berarti puluhan PDF sekaligus; mengerjakannya
 * di dalam permintaan HTTP akan membuat staf menunggu di depan halaman yang
 * akhirnya kehabisan waktu.
 */
class GenerateCertificatePdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $certificateId) {}

    public function handle(CertificatePdfRenderer $renderer): void
    {
        $certificate = Certificate::find($this->certificateId);

        if ($certificate === null) {
            return;
        }

        $certificate->update(['file_path' => $renderer->store($certificate)]);
    }
}
