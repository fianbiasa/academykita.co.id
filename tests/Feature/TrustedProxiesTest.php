<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Platform\Support\TrustedProxies;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Alamat pengunjung di belakang Cloudflare.
 *
 * Situs ini hanya dapat dicapai lewat Cloudflare, sehingga yang menjadi
 * lawan bicara langsung server selalu perantara — bukan pengunjungnya.
 * Tanpa daftar perantara tepercaya, `$request->ip()` mengembalikan
 * alamat Cloudflare yang SAMA untuk setiap orang, dan pembatasan laju
 * "lima pendaftaran per menit per IP" berubah diam-diam menjadi batas
 * global yang dapat dikunci satu orang.
 */
class TrustedProxiesTest extends TestCase
{
    /**
     * Alamat Cloudflare sungguhan dari rentang 104.16.0.0/13.
     */
    private const PERANTARA_CLOUDFLARE = '104.16.0.1';

    private const PENGUNJUNG = '103.47.132.9';

    private function alamatTerbaca(string $remoteAddr, string $forwardedFor): string
    {
        $ip = null;

        $this->app->make('router')->get('/__uji-alamat', function (Request $request) use (&$ip) {
            $ip = $request->ip();

            return 'ok';
        })->middleware('web');

        $this->call(
            'GET',
            '/__uji-alamat',
            server: [
                'REMOTE_ADDR' => $remoteAddr,
                'HTTP_X_FORWARDED_FOR' => $forwardedFor,
            ],
        )->assertOk();

        return (string) $ip;
    }

    #[Test]
    public function alamat_pengunjung_dibaca_dari_perantara_cloudflare(): void
    {
        $this->assertSame(
            self::PENGUNJUNG,
            $this->alamatTerbaca(self::PERANTARA_CLOUDFLARE, self::PENGUNJUNG),
        );
    }

    /**
     * Hosting bersama kerap menaruh proksi sendiri di depan PHP,
     * sehingga lawan bicara langsungnya localhost dan rantainya
     * memanjang. Alamat pengunjung tetap yang paling kiri.
     */
    #[Test]
    public function rantai_lewat_proksi_lokal_tetap_sampai_ke_pengunjung(): void
    {
        $this->assertSame(
            self::PENGUNJUNG,
            $this->alamatTerbaca('127.0.0.1', self::PENGUNJUNG.', '.self::PERANTARA_CLOUDFLARE),
        );
    }

    /**
     * Pagar yang sebenarnya. Permintaan yang datang langsung ke alamat
     * origin — melewati Cloudflare — boleh mengarang header apa pun.
     * Alamat yang dipakai haruslah alamat aslinya, bukan karangannya.
     */
    #[Test]
    public function header_karangan_dari_bukan_perantara_diabaikan(): void
    {
        $this->assertSame(
            '198.51.100.7',
            $this->alamatTerbaca('198.51.100.7', '1.2.3.4'),
        );
    }

    /**
     * X-Forwarded-Host sengaja tidak dipercaya: Cloudflare tidak pernah
     * mengirimnya, sehingga satu-satunya yang dapat mengarangnya adalah
     * pengunjung — dan host palsu melahirkan tautan setel ulang sandi
     * yang menunjuk ke tempat lain.
     */
    #[Test]
    public function host_karangan_tidak_pernah_dipercaya(): void
    {
        $host = null;

        $this->app->make('router')->get('/__uji-host', function (Request $request) use (&$host) {
            $host = $request->getHost();

            return 'ok';
        })->middleware('web');

        $this->call(
            'GET',
            '/__uji-host',
            server: [
                'REMOTE_ADDR' => self::PERANTARA_CLOUDFLARE,
                'HTTP_X_FORWARDED_HOST' => 'penyerang.example',
            ],
        )->assertOk();

        $this->assertNotSame('penyerang.example', $host);
    }

    /**
     * Daftar yang kosong atau rusak akan lolos diam-diam: tidak ada
     * galat, hanya seluruh pengunjung kembali ber-IP sama.
     */
    #[Test]
    public function daftar_rentang_utuh_dan_berbentuk_sah(): void
    {
        $rentang = TrustedProxies::ranges();

        $this->assertNotEmpty($rentang);
        $this->assertContains('104.16.0.0/13', $rentang, 'Rentang Cloudflare hilang dari daftar.');
        $this->assertContains('127.0.0.1', $rentang, 'Proksi lokal hilang dari daftar.');

        foreach ($rentang as $satu) {
            $alamat = str_contains($satu, '/') ? explode('/', $satu)[0] : $satu;

            $this->assertNotFalse(
                filter_var($alamat, FILTER_VALIDATE_IP),
                "Bukan alamat IP yang sah: {$satu}",
            );
        }
    }
}
