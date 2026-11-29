<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Actions;

use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;

/**
 * Mencabut sebuah sertifikat.
 *
 * Barisnya tidak dihapus. Nomor yang pernah terbit harus tetap dapat
 * diverifikasi publik — justru supaya pemeriksa tahu bahwa sertifikat itu
 * ada dan sudah dicabut, bukan sekadar "tidak ditemukan".
 */
class RevokeCertificate
{
    public function handle(Certificate $certificate, string $reason): Certificate
    {
        $certificate->update([
            'status' => CertificateStatus::Revoked,
            'revoked_at' => now(),
            'revocation_reason' => mb_substr($reason, 0, 250),
        ]);

        return $certificate->refresh();
    }
}
