<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Services;

use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;

/**
 * Penomoran sertifikat.
 *
 * Formatnya disimpan sebagai pengaturan, bukan ditulis di kode: format
 * resminya masih menunggu konfirmasi LSP mitra, dan menuliskannya di sini
 * berarti perubahan sepele menuntut deploy.
 *
 * Penanda yang dikenali:
 *   {TAHUN}       2026
 *   {BULAN}       01
 *   {KODE_SKEMA}  AK3U
 *   {TIPE}        PLT / KMP
 *   {URUT}        000123 — berurutan per tahun, enam digit
 */
class CertificateNumberGenerator
{
    public const FORMAT_SETTING = 'certificate.number_format';

    public const DEFAULT_FORMAT = 'KITA/{KODE_SKEMA}/{TAHUN}/{URUT}';

    private const SEQUENCE_LENGTH = 6;

    /**
     * Nomor berikutnya. Harus dipanggil di dalam transaksi yang sudah
     * mengunci tabel sertifikat — lihat IssueCertificate.
     */
    public function next(CertificateType $type, ?string $schemeCode): string
    {
        $year = (string) now()->year;

        $sequence = str_pad(
            (string) ($this->lastSequenceOf($year) + 1),
            self::SEQUENCE_LENGTH,
            '0',
            STR_PAD_LEFT,
        );

        return strtr($this->format(), [
            '{TAHUN}' => $year,
            '{BULAN}' => now()->format('m'),
            '{KODE_SKEMA}' => $schemeCode ?? 'UMUM',
            '{TIPE}' => $type === CertificateType::Kompetensi ? 'KMP' : 'PLT',
            '{URUT}' => $sequence,
        ]);
    }

    /**
     * Urutan terakhir tahun ini.
     *
     * Dibaca dari kolom urutannya sendiri, bukan dari jumlah baris:
     * sertifikat yang dicabut tetap ada dan tetap memakai nomornya,
     * sehingga menghitung baris akan menghasilkan nomor yang bentrok.
     */
    private function lastSequenceOf(string $year): int
    {
        $numbers = Certificate::query()
            ->whereYear('issued_at', $year)
            ->pluck('certificate_number');

        $highest = 0;

        foreach ($numbers as $number) {
            if (preg_match('/(\d{'.self::SEQUENCE_LENGTH.'})(?!.*\d)/', (string) $number, $match) !== 1) {
                continue;
            }

            $highest = max($highest, (int) $match[1]);
        }

        return $highest;
    }

    private function format(): string
    {
        $format = setting(self::FORMAT_SETTING);

        return is_string($format) && str_contains($format, '{URUT}')
            ? $format
            : self::DEFAULT_FORMAT;
    }
}
