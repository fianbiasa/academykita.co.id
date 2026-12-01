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
 * Sisi klien tidak boleh mengirim DELETE, PUT, atau PATCH langsung.
 *
 * Hosting produksi menolak ketiganya di tingkat server: dibalas 403 oleh
 * Apache dan tidak pernah sampai ke Laravel. Gejalanya tidak terlihat di
 * mana pun — tidak ada galat di log aplikasi, tidak ada pesan di layar,
 * hanya tombol hapus yang diam dan halaman yang memuat ulang dengan data
 * yang masih utuh. Butuh membaca log akses server untuk menemukannya.
 *
 * Formulir tidak pernah terkena karena Wayfinder memakai POST dengan
 * `_method` di dalam badannya. Helper di `lib/kirim.ts` menyamakan
 * perlakuan untuk pemanggilan langsung.
 */
class MetodeHttpTest extends TestCase
{
    /**
     * @var list<string>
     */
    private const DILARANG = ['router.delete(', 'router.put(', 'router.patch('];

    #[Test]
    public function klien_tidak_memanggil_metode_yang_diblokir_hosting(): void
    {
        $akar = dirname(__DIR__, 2).'/resources/js';
        $pelanggaran = [];

        $berkas = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($akar, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($berkas as $file) {
            if (! in_array($file->getExtension(), ['ts', 'tsx'], true)) {
                continue;
            }

            $path = $file->getPathname();

            // Helper-nya sendiri justru yang membungkus router.post.
            if (str_ends_with($path, 'lib/kirim.ts')) {
                continue;
            }

            $isi = (string) file_get_contents($path);

            foreach (self::DILARANG as $panggilan) {
                if (str_contains($isi, $panggilan)) {
                    $pelanggaran[] = sprintf(
                        '%s memanggil %s) — pakai hapus() atau perbarui() dari @/lib/kirim.',
                        str_replace($akar.'/', '', $path),
                        rtrim($panggilan, '('),
                    );
                }
            }
        }

        $this->assertSame([], $pelanggaran, implode("\n", $pelanggaran));
    }
}
