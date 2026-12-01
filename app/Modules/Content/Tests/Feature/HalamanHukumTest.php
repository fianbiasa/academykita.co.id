<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Tests\Feature;

use App\Modules\Content\Database\Seeders\HalamanHukumSeeder;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Kebijakan Privasi dan Syarat & Ketentuan.
 *
 * Keduanya ditautkan dari footer SETIAP halaman publik dengan alamat
 * tetap — `/kebijakan-privasi` dan `/syarat-ketentuan`. Selama
 * halamannya tidak ada, yang tersaji kepada pengunjung adalah lembaga
 * pelatihan yang menjanjikan dua dokumen hukum lalu membalas 404.
 */
class HalamanHukumTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Alamatnya ditulis tetap di footer, bukan dibangun dari data.
     * Mengganti slug halamannya akan memutus tautannya tanpa satu pun
     * galat — tes ini yang menangkapnya.
     */
    #[Test]
    public function kedua_halaman_dapat_dibuka_di_alamat_yang_ditautkan_footer(): void
    {
        $this->seed(HalamanHukumSeeder::class);

        foreach (['/kebijakan-privasi', '/syarat-ketentuan'] as $alamat) {
            $this->get($alamat)->assertOk();
        }
    }

    #[Test]
    public function keduanya_terbit_dan_berisi_naskah_lengkap(): void
    {
        $this->seed(HalamanHukumSeeder::class);

        foreach (['kebijakan-privasi', 'syarat-ketentuan'] as $slug) {
            $halaman = Page::where('slug', $slug)->firstOrFail();

            $this->assertSame('published', $halaman->status->value);
            $this->assertNotNull($halaman->meta_description);
            $this->assertGreaterThan(
                3000,
                mb_strlen(strip_tags((string) $halaman->content)),
                "Naskah {$slug} terlalu pendek untuk menjadi dokumen hukum.",
            );
        }
    }

    /**
     * Penyemai ini dijalankan ulang setiap deploy yang menyertakan
     * db:seed. Menimpa berarti mengembalikan hasil suntingan KITA ke
     * naskah bawaan — diam-diam, pada dokumen yang justru paling tidak
     * boleh berubah tanpa sepengetahuan siapa pun.
     */
    #[Test]
    public function menjalankan_ulang_penyemai_tidak_menimpa_suntingan(): void
    {
        $this->seed(HalamanHukumSeeder::class);

        Page::where('slug', 'syarat-ketentuan')
            ->update(['content' => '<p>Naskah hasil suntingan KITA.</p>']);

        $this->seed(HalamanHukumSeeder::class);

        $this->assertSame(
            '<p>Naskah hasil suntingan KITA.</p>',
            Page::where('slug', 'syarat-ketentuan')->firstOrFail()->content,
        );
        $this->assertSame(2, Page::whereIn('slug', [
            'kebijakan-privasi', 'syarat-ketentuan',
        ])->count());
    }

    /**
     * Naskahnya disunting lewat editor kaya, dan editor itu melewatkan
     * isinya ke pembersih HTML daftar-izin. Tag di luar daftar izin
     * akan LENYAP pada penyimpanan pertama — judul bagian hilang,
     * daftar bernomor rata menjadi paragraf — tanpa ada yang
     * memberitahu bahwa naskahnya baru saja rusak.
     *
     * Yang dibandingkan adalah tag yang tersisa, bukan teksnya huruf
     * per huruf: pembersih memang menormalkan tanda kutip menjadi
     * entitas dan memaksakan rel="noopener" pada tautan, dan keduanya
     * bukan kerusakan.
     */
    #[Test]
    public function tidak_ada_tag_yang_lenyap_saat_naskahnya_dibersihkan(): void
    {
        $this->seed(HalamanHukumSeeder::class);

        $pembersih = app(HtmlSanitizer::class);

        foreach (['kebijakan-privasi', 'syarat-ketentuan'] as $slug) {
            $asli = (string) Page::where('slug', $slug)->firstOrFail()->content;

            $this->assertSame(
                $this->tagDi($asli),
                $this->tagDi((string) $pembersih->clean($asli)),
                "Ada tag pada naskah {$slug} yang lenyap setelah dibersihkan.",
            );
        }
    }

    /**
     * Nama tag beserta jumlah kemunculannya.
     *
     * @return array<string, int>
     */
    private function tagDi(string $html): array
    {
        preg_match_all('/<([a-z0-9]+)[\s>]/i', $html, $cocok);

        $jumlah = array_count_values(array_map(mb_strtolower(...), $cocok[1]));
        ksort($jumlah);

        return $jumlah;
    }
}
