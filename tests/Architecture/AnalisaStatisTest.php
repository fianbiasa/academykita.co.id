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

/**
 * Jangkauan analisa statis harus ikut tumbuh bersama modul.
 *
 * Larastan menyimpulkan tipe kolom model dari berkas migrasi, dan daftar
 * direktori migrasi di phpstan.neon ditulis satu per satu. Ketika modul
 * baru lahir, daftar itu mudah terlupakan — dan akibatnya tidak terlihat
 * sebagai galat melainkan sebagai banjir "Access to an undefined
 * property" pada modul baru tersebut.
 *
 * Itu benar-benar terjadi: modul Event dan Affiliate tidak pernah
 * terdaftar, PHPStan melaporkan 115 galat, dan integrasi berkelanjutan
 * merah selama delapan belas kali berturut-turut tanpa seorang pun
 * menyadari sebabnya.
 */
class AnalisaStatisTest extends TestCase
{
    #[Test]
    public function setiap_migrasi_modul_terdaftar_di_phpstan(): void
    {
        $akar = dirname(__DIR__, 2);
        $konfigurasi = (string) file_get_contents($akar.'/phpstan.neon');

        $belumTerdaftar = [];

        foreach ((array) glob($akar.'/app/Modules/*/Database/Migrations') as $direktori) {
            $relatif = str_replace($akar.'/', '', (string) $direktori);

            if (! str_contains($konfigurasi, '- '.$relatif)) {
                $belumTerdaftar[] = $relatif;
            }
        }

        $this->assertSame([], $belumTerdaftar, sprintf(
            "Direktori migrasi ini belum ada di databaseMigrationsPath pada phpstan.neon:\n%s",
            implode("\n", $belumTerdaftar),
        ));
    }
}
