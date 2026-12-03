<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Unit;

use App\Support\NamaIkonLucide;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Daftar nama ikon di PHP harus sama dengan pustaka yang merendernya.
 *
 * Validasi server menolak nama yang tidak ada di daftar ini. Begitu
 * lucide-react dinaikkan versinya, nama-nama baru akan ditolak di
 * halaman admin meski ikonnya sudah ada di peramban — dan tidak ada
 * yang memberi tahu siapa pun. Tes ini yang memberi tahu.
 */
class NamaIkonLucideTest extends TestCase
{
    #[Test]
    public function daftar_nama_sama_dengan_paket_lucide_react_yang_terpasang(): void
    {
        $terpasang = $this->namaDariPaket();

        $hilang = array_values(array_diff($terpasang, NamaIkonLucide::semua()));
        $berlebih = array_values(array_diff(NamaIkonLucide::semua(), $terpasang));

        $this->assertSame([], $hilang, 'Ada nama ikon di lucide-react yang belum ada di NamaIkonLucide. '
            .'Bangkitkan ulang daftarnya dari paket, lalu perbarui VERSI_SUMBER.');
        $this->assertSame([], $berlebih, 'NamaIkonLucide memuat nama yang sudah tidak ada di lucide-react.');
    }

    #[Test]
    public function versi_sumber_sama_dengan_paket_yang_terpasang(): void
    {
        $this->assertSame($this->versiPaket(), NamaIkonLucide::VERSI_SUMBER);
    }

    #[Test]
    public function nama_font_awesome_yang_pernah_lolos_ke_produksi_ditolak(): void
    {
        $this->assertFalse(NamaIkonLucide::sah('circle-person-arms-spread'));
        $this->assertFalse(NamaIkonLucide::sah('book-exclamation-point'));
        $this->assertFalse(NamaIkonLucide::sah('helmet-safety'));
    }

    #[Test]
    public function nama_kosong_dan_nama_yang_hampir_benar_ditolak(): void
    {
        $this->assertFalse(NamaIkonLucide::sah(null));
        $this->assertFalse(NamaIkonLucide::sah(''));
        $this->assertFalse(NamaIkonLucide::sah('Hard-Hat'), 'Lucide hanya mengenal huruf kecil.');
        $this->assertFalse(NamaIkonLucide::sah('hard_hat'));
        $this->assertFalse(NamaIkonLucide::sah('zapp'));
    }

    #[Test]
    public function nama_yang_dipakai_bidang_pelatihan_di_produksi_diterima(): void
    {
        foreach (['hard-hat', 'flame', 'fuel', 'brick-wall', 'shield-check', 'wrench'] as $nama) {
            $this->assertTrue(NamaIkonLucide::sah($nama), "{$nama} seharusnya dikenali Lucide.");
        }
    }

    /**
     * @return list<string>
     */
    private function namaDariPaket(): array
    {
        preg_match_all('/^  "([^"]+)":/m', $this->sumberPaket(), $cocok);

        $nama = $cocok[1];
        sort($nama);

        $this->assertNotEmpty($nama, 'Tidak ada nama ikon terbaca dari lucide-react.');

        return $nama;
    }

    private function versiPaket(): string
    {
        preg_match('/lucide-react v([0-9]+\.[0-9]+\.[0-9]+)/', $this->sumberPaket(), $cocok);

        return $cocok[1] ?? 'tidak terbaca';
    }

    private function sumberPaket(): string
    {
        $berkas = dirname(__DIR__, 2).'/node_modules/lucide-react/dist/esm/dynamicIconImports.js';

        if (! is_file($berkas)) {
            $this->markTestSkipped('node_modules/lucide-react belum terpasang.');
        }

        return (string) file_get_contents($berkas);
    }
}
