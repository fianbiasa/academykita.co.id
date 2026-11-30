<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Build tidak boleh bergantung pada jaringan untuk font.
 *
 * Plugin font Laravel mengunduh berkasnya dari bunny.net SAAT BUILD, dan
 * letak cache-nya dipaku ke `node_modules/.cache/...` — yang dihapus
 * `npm ci` pada setiap deploy. Hosting yang tidak dapat menjangkaunya
 * membuat build gagal dengan ETIMEDOUT dan menghentikan deploy di tengah
 * jalan, meninggalkan situs di mode pemeliharaan. Itu terjadi di
 * produksi.
 *
 * Cache-nya kini ikut repositori dan dipulihkan `deploy.sh`. Tes ini
 * menjaga keduanya tetap ada.
 */
class FontCacheTest extends TestCase
{
    #[Test]
    public function cache_font_ikut_repositori(): void
    {
        $dir = resource_path('fonts/cache');

        $this->assertDirectoryExists($dir, 'resources/fonts/cache hilang; build akan mencoba mengunduh font.');

        $berkas = array_values(array_diff((array) scandir($dir), ['.', '..', '.gitignore']));

        $this->assertNotEmpty($berkas, 'resources/fonts/cache kosong; lihat README di dalamnya.');
    }

    /**
     * Urutannya penting: pemulihan harus terjadi SETELAH `npm ci`
     * menghapus node_modules, dan SEBELUM `npm run build` membacanya.
     */
    #[Test]
    public function deploy_memulihkan_cache_di_antara_npm_ci_dan_build(): void
    {
        $skrip = (string) file_get_contents(base_path('deploy.sh'));

        /*
         * Dicocokkan pada AWAL BARIS. Nama perintahnya muncul juga di
         * dalam label `LANGKAH='npm ci && npm run build'` satu baris di
         * atasnya, dan pencarian biasa menemukan label itu lebih dulu —
         * sehingga urutannya terbaca terbalik.
         */
        $ci = mb_strpos($skrip, "\nnpm ci");
        $pulih = mb_strpos($skrip, "\ncp -a resources/fonts/cache/.");
        $build = mb_strpos($skrip, "\nnpm run build");

        $this->assertIsInt($ci, 'Langkah npm ci tidak ditemukan di deploy.sh.');
        $this->assertIsInt($pulih, 'deploy.sh tidak memulihkan cache font.');
        $this->assertIsInt($build, 'Langkah npm run build tidak ditemukan di deploy.sh.');

        $this->assertGreaterThan($ci, $pulih, 'Cache dipulihkan sebelum npm ci, sehingga langsung terhapus lagi.');
        $this->assertLessThan($build, $pulih, 'Cache dipulihkan setelah build, sehingga buildnya tetap mengunduh.');
    }
}
