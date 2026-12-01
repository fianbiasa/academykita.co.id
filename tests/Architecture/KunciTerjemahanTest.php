<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Setiap kunci terjemahan yang dipakai antarmuka harus benar-benar ada.
 *
 * Kunci yang hilang tidak menimbulkan galat apa pun: React menampilkan
 * kuncinya mentah-mentah, dan "auth.sign_in" terpampang di halaman daftar
 * selama berhari-hari sampai ada yang kebetulan membukanya. Tidak ada tes
 * yang gagal, tidak ada baris log, tidak ada gejala.
 *
 * Diperiksa pada KEDUA bahasa. Yang paling mudah lolos justru bahasa
 * Inggris — halamannya jarang dibuka saat membangun fitur, sehingga kunci
 * yang hanya ditambahkan ke kamus Indonesia tidak pernah terlihat.
 */
class KunciTerjemahanTest extends TestCase
{
    /**
     * Berkas yang isinya memang bukan kunci harfiah.
     *
     * t() sesekali dipanggil dengan kunci yang dirangkai dari variabel —
     * misalnya nama status yang datang dari server. Polanya tidak dapat
     * diperiksa di sini, dan memaksanya hanya melahirkan pengecualian
     * yang lebih sulit dibaca daripada masalahnya.
     */
    private const POLA_KUNCI = "/\\bt\\(\\s*'([a-z0-9_]+(?:\\.[a-z0-9_]+)+)'/i";

    #[Test]
    public function setiap_kunci_yang_dipakai_antarmuka_ada_di_kedua_kamus(): void
    {
        $id = $this->kamus('id');
        $en = $this->kamus('en');

        $hilang = [];

        foreach ($this->berkasAntarmuka() as $berkas) {
            $isi = (string) file_get_contents($berkas);

            preg_match_all(self::POLA_KUNCI, $isi, $cocok);

            foreach ($cocok[1] as $kunci) {
                $kurang = array_values(array_filter([
                    in_array($kunci, $id, true) ? null : 'id',
                    in_array($kunci, $en, true) ? null : 'en',
                ]));

                if ($kurang !== []) {
                    $relatif = str_replace(base_path().'/', '', $berkas);
                    $hilang[] = "{$kunci} (tidak ada di: ".implode(', ', $kurang).") — {$relatif}";
                }
            }
        }

        $this->assertSame(
            [],
            array_values(array_unique($hilang)),
            "Kunci terjemahan berikut dipakai antarmuka tetapi tidak ada di kamusnya.\n"
            ."Yang tampil di layar pengunjung adalah kuncinya sendiri, bukan teksnya.\n"
            .implode("\n", array_unique($hilang)),
        );
    }

    /**
     * @return list<string>
     */
    private function kamus(string $locale): array
    {
        /** @var array<string, mixed> $isi */
        $isi = require base_path("lang/{$locale}/ui.php");

        return $this->ratakan($isi);
    }

    /**
     * @param  array<string, mixed>  $isi
     * @return list<string>
     */
    private function ratakan(array $isi, string $awalan = ''): array
    {
        $kunci = [];

        foreach ($isi as $nama => $nilai) {
            $penuh = $awalan === '' ? (string) $nama : "{$awalan}.{$nama}";

            if (is_array($nilai)) {
                $kunci = [...$kunci, ...$this->ratakan($nilai, $penuh)];

                continue;
            }

            $kunci[] = $penuh;
        }

        return $kunci;
    }

    /**
     * @return list<string>
     */
    private function berkasAntarmuka(): array
    {
        $berkas = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('js')),
        );

        foreach ($iterator as $item) {
            if ($item instanceof \SplFileInfo && in_array($item->getExtension(), ['ts', 'tsx'], true)) {
                $berkas[] = $item->getPathname();
            }
        }

        return $berkas;
    }
}
