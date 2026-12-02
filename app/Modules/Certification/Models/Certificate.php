<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Models;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Database\Factories\CertificateFactory;
use App\Modules\Certification\Enums\CertificateIssuer;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sertifikat yang diterbitkan KITA.
 *
 * @property int $id
 * @property string $certificate_number
 * @property string $verification_token
 * @property string $holder_name
 * @property string $scheme_name
 *
 * Relasi skema BOLEH kosong: kolomnya nullable, dan sertifikat kursus
 * daring memang tidak terikat skema pelatihan mana pun. Tanpa penanda
 * nullable di sini, analisa statis menjanjikan objek yang selalu ada —
 * dan \$certificate->scheme->name menjadi galat fatal yang baru muncul
 * di produksi, pada sertifikat kursus pertama yang dicetak.
 * @property-read TrainingScheme|null $scheme
 * @property CertificateType $type
 * @property CertificateIssuer $issuer
 * @property CertificateStatus $status
 * @property CarbonInterface $issued_at
 * @property CarbonInterface|null $valid_until
 * @property CarbonInterface|null $revoked_at
 * @property string|null $revocation_reason
 * @property string|null $issuer_name
 * @property string|null $holder_nik
 * @property string|null $file_path
 * @property int $user_id
 * @property int|null $enrollment_id
 */
#[Fillable([
    'certificate_number', 'verification_token', 'user_id', 'enrollment_id',
    'course_enrollment_id', 'training_scheme_id', 'type', 'issuer', 'issuer_name',
    'holder_name', 'holder_nik', 'scheme_name', 'issued_at', 'valid_until',
    'file_path', 'status', 'revoked_at', 'revocation_reason', 'issued_by',
])]
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CertificateType::class,
            'issuer' => CertificateIssuer::class,
            'status' => CertificateStatus::class,
            'issued_at' => 'date',
            'valid_until' => 'date',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }

    /**
     * Staf yang menerbitkan.
     *
     * Namanya BUKAN issuer(): kolom `issuer` sudah menyimpan enum lembaga
     * penerbit, dan Eloquent mendahulukan atribut atas relasi — sehingga
     * $certificate->issuer akan mengembalikan enum itu, bukan penggunanya,
     * tanpa satu pun galat yang terlihat.
     *
     * @return BelongsTo<User, $this>
     */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    /**
     * Masa berlaku yang kosong berarti berlaku selamanya.
     */
    public function hasExpired(): bool
    {
        /*
         * endOfDay(): valid_until adalah tanggal, bukan saat. Sertifikat
         * yang berlaku "sampai 30 Mei" masih sah sepanjang tanggal 30.
         * Tanpa ini halaman verifikasi publik menyatakannya tidak berlaku
         * sejak tengah malam, satu hari penuh lebih awal daripada
         * penandaan terjadwalnya sendiri.
         */
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }

    /**
     * Berlaku di mata publik.
     *
     * Masa berlaku diperiksa langsung, bukan hanya mengandalkan status:
     * penandaan kedaluwarsa berjalan sekali sehari, dan di antara dua
     * jalannya ada sertifikat yang sudah lewat tetapi statusnya belum
     * berubah.
     */
    public function isValid(): bool
    {
        return $this->status->isValid() && ! $this->hasExpired();
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function issued(Builder $query): void
    {
        $query->where('status', CertificateStatus::Issued->value);
    }
}
