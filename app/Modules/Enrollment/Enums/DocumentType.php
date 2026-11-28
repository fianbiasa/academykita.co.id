<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Enums;

enum DocumentType: string
{
    case Ktp = 'ktp';
    case Ijazah = 'ijazah';
    case PasFoto = 'pas_foto';
    case Cv = 'cv';
    case SuratPengalaman = 'surat_pengalaman';
    case SuratKeteranganSehat = 'surat_keterangan_sehat';
    case Npwp = 'npwp';
    case SertifikatPendukung = 'sertifikat_pendukung';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP',
            self::Ijazah => 'Ijazah Terakhir',
            self::PasFoto => 'Pas Foto',
            self::Cv => 'Curriculum Vitae',
            self::SuratPengalaman => 'Surat Keterangan Pengalaman Kerja',
            self::SuratKeteranganSehat => 'Surat Keterangan Sehat',
            self::Npwp => 'NPWP',
            self::SertifikatPendukung => 'Sertifikat Pendukung',
            self::Lainnya => 'Berkas Lainnya',
        };
    }

    /**
     * Berkas yang wajib ada pada setiap pendaftaran.
     *
     * @return list<self>
     */
    public static function required(): array
    {
        return [self::Ktp, self::Ijazah, self::PasFoto];
    }

    public function isRequired(): bool
    {
        return in_array($this, self::required(), true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $case): array => $carry + [$case->value => $case->label()],
            [],
        );
    }
}
