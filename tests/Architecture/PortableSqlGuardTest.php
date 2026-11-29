<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Melarang fungsi SQL yang hanya ada di satu basis data.
 *
 * Pengembangan memakai SQLite, produksi memakai MariaDB. Fungsi tanggal
 * dan teks keduanya berbeda nama, sehingga kueri yang memakai salah
 * satunya berjalan mulus di mesin pengembang dan membalas galat 500 di
 * produksi — pada halaman yang seluruh tesnya hijau.
 *
 * Tes ini pernah menangkap kejadian nyata: `strftime('%Y-%m', start_date)`
 * pada penyaring bulan di halaman jadwal membuat /jadwal?bulan=... menjadi
 * 500 di produksi selama berminggu-minggu.
 */
class PortableSqlGuardTest extends TestCase
{
    /**
     * Fungsi yang hanya dikenal salah satu basis data.
     *
     * @var array<string, string>
     */
    private const DIALECT_ONLY = [
        'strftime' => 'SQLite',
        'julianday' => 'SQLite',
        'DATE_FORMAT' => 'MySQL/MariaDB',
        'STR_TO_DATE' => 'MySQL/MariaDB',
        'GROUP_CONCAT' => 'SQLite & MySQL berbeda sintaks',
        'IFNULL' => 'SQLite & MySQL, bukan COALESCE yang baku',
    ];

    #[Test]
    public function kode_aplikasi_tidak_memakai_fungsi_khas_satu_basis_data(): void
    {
        $violations = [];

        foreach ($this->phpFiles('app') as $path => $contents) {
            foreach (self::DIALECT_ONLY as $needle => $dialect) {
                /*
                 * Harus berbentuk pemanggilan fungsi. Tanpa tanda kurung,
                 * aturan validasi Laravel `date_format:Y-m` ikut tertangkap
                 * sebagai DATE_FORMAT milik MySQL — lapor palsu yang
                 * membuat penjagaan ini diabaikan orang.
                 */
                if (preg_match('/\b'.preg_quote($needle, '/').'\s*\(/i', $contents) !== 1) {
                    continue;
                }

                $violations[] = "{$path} memakai {$needle} ({$dialect}).";
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Kueri berikut hanya berjalan di satu basis data:\n".implode("\n", $violations)
            ."\nPakai pembanding rentang tanggal atau whereYear/whereMonth yang disusun Laravel.",
        );
    }

    /**
     * @return array<string, string>
     */
    private function phpFiles(string $relative): array
    {
        $root = dirname(__DIR__, 2).'/'.$relative;
        $files = [];

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            // Berkas tes modul boleh menyebut nama fungsinya.
            if (str_contains($file->getPathname(), '/Tests/')) {
                continue;
            }

            /*
             * Kunci memakai jalur lengkap, bukan nama berkas. Proyek ini
             * punya dua BatchController.php di direktori berbeda, dan
             * kunci sependek nama membuat yang satu menimpa yang lain —
             * berkas yang bermasalah tidak pernah ikut diperiksa.
             */
            $path = str_replace(dirname(__DIR__, 2).'/', '', $file->getPathname());

            $files[$path] = (string) file_get_contents($file->getPathname());
        }

        return $files;
    }
}
