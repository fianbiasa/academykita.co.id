<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Actions;

use App\Modules\Certification\Enums\CertificateIssuer;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificateNumberGenerator;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menerbitkan satu sertifikat untuk sebuah pendaftaran.
 */
class IssueCertificate
{
    public function __construct(private readonly CertificateNumberGenerator $numbers) {}

    /**
     * Mengembalikan sertifikat yang sudah ada bila pendaftaran ini pernah
     * diterbitkan sertifikatnya dengan tipe yang sama.
     *
     * @param  array{issuer?: CertificateIssuer, issuerName?: ?string, validMonths?: ?int, schemeCode?: ?string, schemeName?: ?string, holderNik?: ?string}  $options
     */
    public function handle(
        Enrollment $enrollment,
        User $issuedBy,
        CertificateType $type = CertificateType::Pelatihan,
        array $options = [],
    ): Certificate {
        return DB::transaction(function () use ($enrollment, $issuedBy, $type, $options): Certificate {
            /*
             * Tabel dikunci sebelum nomor dihitung. Penerbitan massal per
             * batch menjalankan ini berkali-kali dalam satu permintaan, dan
             * dua staf yang menekan tombolnya bersamaan akan sama-sama
             * membaca urutan terakhir yang sama — lalu salah satunya
             * ditolak indeks unik, di tengah penerbitan yang separuh jadi.
             */
            $existing = Certificate::query()
                ->where('enrollment_id', $enrollment->getKey())
                ->where('type', $type->value)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $participant = $enrollment->participant;
            $issuedAt = now();
            $validMonths = $options['validMonths'] ?? null;

            return Certificate::create([
                'certificate_number' => $this->numbers->next($type, $options['schemeCode'] ?? null),
                'verification_token' => Str::random(32),
                'user_id' => $enrollment->user_id,
                'enrollment_id' => $enrollment->getKey(),
                'training_scheme_id' => $enrollment->trainingSchemeId(),
                'type' => $type,
                'issuer' => $options['issuer'] ?? CertificateIssuer::Kita,
                'issuer_name' => $options['issuerName'] ?? null,

                /*
                 * Disalin, bukan dirujuk. Sertifikat adalah dokumen hukum:
                 * isinya mencerminkan keadaan saat terbit, dan tidak boleh
                 * ikut berubah ketika peserta mengganti namanya atau staf
                 * menyunting nama skema.
                 */
                'holder_name' => (string) $participant?->name,
                'holder_nik' => $options['holderNik'] ?? null,
                'scheme_name' => $options['schemeName'] ?? 'Pelatihan',

                'issued_at' => $issuedAt->toDateString(),
                'valid_until' => $validMonths === null
                    ? null
                    : $issuedAt->copy()->addMonths($validMonths)->toDateString(),
                'status' => CertificateStatus::Issued,
                'issued_by' => $issuedBy->getKey(),
            ]);
        });
    }
}
