<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Unit;

use App\Support\AlamatSitus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pemisahan host penyaji dari domain terdaftar.
 *
 * Satu APP_URL memuat dua hal yang berbeda nasibnya. Host penyaji boleh
 * berpindah antara apex dan `www.` mengikuti pengalihan di Cloudflare;
 * domain terdaftarnya tidak boleh ikut, karena ia yang mengikat passkey
 * dan yang tercetak di lembar sertifikat.
 */
class AlamatSitusTest extends TestCase
{
    #[Test]
    public function host_mengikuti_apa_yang_tertulis_di_app_url(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $this->assertSame('https://www.academykita.co.id', AlamatSitus::asal());
        $this->assertSame('www.academykita.co.id', AlamatSitus::host());
    }

    #[Test]
    public function garis_miring_penutup_tidak_ikut_terbawa(): void
    {
        /*
         * useOrigin menyambungnya langsung dengan jalur rute. Satu garis
         * miring yang tertinggal melahirkan "//webhook/kirim/email" —
         * alamat yang sah bagi parser, tetapi bukan yang terdaftar.
         */
        config(['app.url' => 'https://www.academykita.co.id/']);

        $this->assertSame('https://www.academykita.co.id', AlamatSitus::asal());
    }

    #[Test]
    public function domain_terdaftar_tidak_ikut_berpindah_ke_www(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);
        $this->assertSame('academykita.co.id', AlamatSitus::domain());

        config(['app.url' => 'https://academykita.co.id']);
        $this->assertSame('academykita.co.id', AlamatSitus::domain());
    }

    /**
     * Keduanya milik kita, dan ceremony passkey dapat berjalan di mana
     * pun pengunjungnya berada saat itu.
     */
    #[Test]
    public function asal_yang_diizinkan_memuat_apex_dan_www_sekaligus(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $this->assertSame([
            'https://academykita.co.id',
            'https://www.academykita.co.id',
        ], AlamatSitus::asalDiizinkan());
    }

    /**
     * Passkey terikat pada RP ID yang dipakai saat ia didaftarkan.
     * Seluruh passkey yang ada lahir dengan `academykita.co.id`; membaca
     * host mentah dari APP_URL yang sudah berpindah ke `www.` akan
     * menolak semuanya sekaligus, tanpa cara memulihkan selain mendaftar
     * ulang satu per satu.
     */
    #[Test]
    public function rp_id_passkey_tetap_di_domain_terdaftar_saat_app_url_pindah_ke_www(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $fortify = require base_path('config/fortify.php');

        $this->assertSame('academykita.co.id', $fortify['passkeys']['relying_party_id']);
        $this->assertContains('https://academykita.co.id', $fortify['passkeys']['allowed_origins']);
        $this->assertContains('https://www.academykita.co.id', $fortify['passkeys']['allowed_origins']);
    }
}
