<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Services;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Shared\Services\QrCodeRenderer;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Membuat berkas PDF sebuah sertifikat.
 *
 * Tata letaknya sengaja netral — logo resolusi tinggi, tanda tangan, dan
 * rancangan resmi KITA belum tersedia. Yang pasti dan tidak boleh berubah
 * sudah dipenuhi: nomor, nama pemegang, skema, tanggal, masa berlaku, dan
 * QR menuju halaman verifikasi.
 */
class CertificatePdfRenderer
{
    public const DIRECTORY = 'sertifikat';

    public function __construct(
        private readonly QrCodeRenderer $qr,
        private readonly PrivateFileStorage $files,
    ) {}

    /**
     * Menghasilkan PDF, menyimpannya, dan mengembalikan path-nya.
     *
     * Berkasnya dinamai dari token verifikasi, bukan dari nomor sertifikat:
     * nomor resmi memuat garis miring, dan garis miring di dalam nama
     * berkas adalah pemisah direktori.
     */
    public function store(Certificate $certificate): string
    {
        return $this->files->putContents(
            self::DIRECTORY,
            $certificate->verification_token.'.pdf',
            $this->render($certificate),
        );
    }

    public function render(Certificate $certificate): string
    {
        $url = route('certificates.verify', ['token' => $certificate->verification_token]);

        return Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'verificationUrl' => $url,
            'qr' => $this->qr->pngDataUri($url),
            'company' => [
                'name' => (string) setting('company.name', 'Kompetensi Indonesia Training Academy'),
                'legal_name' => (string) setting('company.legal_name', ''),
                'status' => (string) setting('company.operational_status', ''),
                'address' => (string) setting('contact.address', ''),
            ],
        ])->setPaper('a4', 'landscape')->output();
    }

    public function downloadName(Certificate $certificate): string
    {
        $slug = str_replace(['/', '\\', ' '], '-', $certificate->certificate_number);

        return "Sertifikat-{$slug}.pdf";
    }
}
