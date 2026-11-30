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
 * Halaman area kerja memakai token, bukan kelas yang ditulis keras.
 *
 * `lib/theme.ts` ada supaya arah desain dapat diganti dengan menyunting
 * satu berkas. Janji itu hanya berlaku selama halamannya benar-benar
 * membaca token — dan sebuah halaman yang menulis `rounded-xl border`
 * sendiri akan diam-diam tertinggal di desain lama.
 *
 * Itu persis yang terjadi: dua puluh delapan dari empat puluh delapan
 * halaman area kerja tidak menyentuh token sama sekali, sehingga
 * pergantian desain hanya tampak di dasbor dan tidak di tempat lain.
 */
class TokenTampilanTest extends TestCase
{
    /**
     * Kelas yang kini punya tokennya sendiri.
     *
     * @var array<string, string>
     */
    private const DILARANG = [
        'className="flex flex-col gap-6 p-4"' => 'layout.page',
        'className="rounded-xl border p-5"' => 'surface.card',
        'className="rounded-xl border p-4"' => 'surface.card',
        'rounded-lg border bg-muted/40' => 'surface.inset',
        'rounded-lg border bg-muted/30' => 'surface.inset',
        'text-xl font-semibold' => 'text.pageTitle',
        'text-base font-semibold' => 'text.sectionTitle',
        'text-sm text-muted-foreground' => 'text.muted',
    ];

    /**
     * @var list<string>
     */
    private const DIREKTORI = [
        'resources/js/pages/admin',
        'resources/js/pages/mentor',
        'resources/js/pages/participant',
        'resources/js/pages/affiliate',
        'resources/js/pages/docs',
    ];

    #[Test]
    public function halaman_area_kerja_tidak_menulis_kelas_bertoken_secara_manual(): void
    {
        $akar = dirname(__DIR__, 2);
        $pelanggaran = [];

        foreach (self::DIREKTORI as $relatif) {
            $direktori = $akar.'/'.$relatif;

            if (! is_dir($direktori)) {
                continue;
            }

            $berkas = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($direktori, RecursiveDirectoryIterator::SKIP_DOTS),
            );

            /** @var SplFileInfo $file */
            foreach ($berkas as $file) {
                if ($file->getExtension() !== 'tsx') {
                    continue;
                }

                $isi = (string) file_get_contents($file->getPathname());

                foreach (self::DILARANG as $kelas => $token) {
                    if (str_contains($isi, $kelas)) {
                        $pelanggaran[] = sprintf(
                            '%s menulis "%s" — pakai %s dari @/lib/theme.',
                            str_replace($akar.'/', '', $file->getPathname()),
                            $kelas,
                            $token,
                        );
                    }
                }
            }
        }

        $this->assertSame([], $pelanggaran, implode("\n", $pelanggaran));
    }
}
