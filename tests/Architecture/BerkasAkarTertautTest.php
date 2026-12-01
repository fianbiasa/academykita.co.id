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
 * Setiap berkas akar yang ditautkan di <head> harus benar-benar ada.
 *
 * Ikon dan manifes yang hilang tidak menimbulkan galat apa pun: halaman
 * tetap terbuka, dan satu-satunya jejaknya adalah 404 di konsol peramban
 * serta di log server — pada SETIAP kunjungan. Pernah terjadi:
 * /favicon.ico tidak pernah ada sejak awal.
 */
class BerkasAkarTertautTest extends TestCase
{
    #[Test]
    public function berkas_yang_ditautkan_di_head_benar_benar_ada(): void
    {
        $blade = (string) file_get_contents(resource_path('views/app.blade.php'));

        /*
         * Hanya tautan ke berkas di akar situs. Yang dibangun Vite
         * punya alamat berhash dan tidak pernah ditulis tangan di sini;
         * alamat luar jelas bukan tanggung jawab repositori ini.
         */
        preg_match_all('/(?:href|content)="\/([a-z0-9._-]+\.[a-z0-9]{2,5})"/i', $blade, $cocok);

        $hilang = array_values(array_filter(
            array_unique($cocok[1]),
            fn (string $berkas): bool => ! is_file(public_path($berkas)),
        ));

        $this->assertSame(
            [],
            $hilang,
            "Berkas berikut ditautkan di app.blade.php tetapi tidak ada di public/.\n"
            ."Setiap kunjungan akan meninggalkan 404 tanpa satu pun gejala lain.\n"
            .implode("\n", $hilang),
        );
    }
}
