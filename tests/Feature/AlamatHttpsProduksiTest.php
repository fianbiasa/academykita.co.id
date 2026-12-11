<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Skema alamat yang dibuat aplikasi di produksi.
 *
 * Pengunjung selalu membuka situs lewat https, tetapi origin masih
 * menjawab http dengan 200 — dan permintaan http itulah yang dipakai
 * sebagai cetakan saat aplikasi membuat alamat absolut. Alamat yang
 * lahir dari sana ikut tersimpan di tempat yang dibaca ulang orang
 * lain: cache sitemap, dan dulu cache menu, yang pada 4 Desember 2026
 * mematikan seluruh menu situs sebagai mixed content.
 */
class AlamatHttpsProduksiTest extends TestCase
{
    #[Test]
    public function alamat_di_produksi_tetap_https_meski_permintaannya_datang_lewat_http(): void
    {
        $this->jalankanSebagaiProduksi(function (): void {
            $this->assertStringStartsWith('https://', route('home'));
            $this->assertStringStartsWith('https://', route('schemes.index'));
            $this->assertStringStartsWith('https://', url('/berkas.pdf'));
            $this->assertStringStartsWith('https://', URL::signedRoute('home'));
        });
    }

    /**
     * Alamat yang dibuat aplikasi tidak boleh bergantung pada pintu mana
     * yang kebetulan dipakai permintaannya.
     *
     * Sebagian alamat itu tidak dipakai sekali lalu habis: URL webhook
     * tersimpan di kirim.id, `callback_url` dikirim ke gateway
     * pembayaran, dan keduanya dibaca kembali berhari-hari kemudian oleh
     * pengirim yang TIDAK mengikuti pengalihan. Sejak Cloudflare
     * mengalihkan apex ke `www.`, alamat apex yang terlanjur tersimpan
     * dijawab 301 sebelum menyentuh origin — delapan webhook kirim.id
     * gagal antara 4–11 Desember 2026 karena itu.
     */
    #[Test]
    public function alamat_di_produksi_memakai_host_kanonis_bukan_host_permintaannya(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $this->jalankanSebagaiProduksi(function (): void {
            // Permintaan tes berjalan di host lain; yang menang APP_URL.
            $this->assertSame(
                'https://www.academykita.co.id/webhook/kirim/email',
                route('webhook.kirim.email'),
            );
            $this->assertSame(
                'https://www.academykita.co.id/webhook/kirim/notif',
                route('webhook.kirim.notif'),
            );
            $this->assertSame(
                'https://www.academykita.co.id/webhook/duitku',
                route('webhook.duitku'),
            );
            $this->assertSame(
                'https://www.academykita.co.id/webhook/qris',
                route('webhook.qris'),
            );

            $this->assertSame('https://www.academykita.co.id', route('home'));
            $this->assertStringStartsWith('https://www.academykita.co.id?', URL::signedRoute('home'));
        });
    }

    #[Test]
    public function di_luar_produksi_skemanya_dibiarkan_apa_adanya(): void
    {
        /*
         * Pengembangan berjalan di atas http. Memaksa https di sana
         * membuat setiap tautan menunjuk ke alamat yang tidak
         * mendengarkan.
         */
        $this->assertStringStartsWith('http://', route('home'));
    }

    /**
     * Asalnya pun dibiarkan: pengembangan berjalan di host lain, dan
     * memakunya ke host produksi membuat setiap tautan menunjuk ke
     * tempat yang tidak mendengarkan.
     */
    #[Test]
    public function di_luar_produksi_asalnya_dibiarkan_apa_adanya(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $this->assertStringNotContainsString('academykita.co.id', route('home'));
    }

    /**
     * Menjalankan pemeriksaan seolah aplikasi sedang berjalan di produksi.
     *
     * AppServiceProvider dijalankan ulang karena skema itu dipasang di
     * sana, pada saat boot. Boot versi produksi ikut membawa pengiring
     * yang berumur sepanjang proses — larangan perintah perusak basis
     * data, relasi malas yang dibiarkan lewat, syarat sandi yang lebih
     * ketat — sehingga provider dijalankan ulang sekali lagi sebagai
     * `testing` di `finally`. Skema dan asal paksanya sendiri tidak
     * punya pasangan yang mencabut, jadi keduanya dilepas dengan
     * tangan.
     *
     * Dibiarkan menempel, tes lain dalam proses yang sama ikut terkena
     * tanpa pernah memintanya.
     */
    private function jalankanSebagaiProduksi(callable $pemeriksaan): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        try {
            (new AppServiceProvider($this->app))->boot();

            $pemeriksaan();
        } finally {
            $this->app->detectEnvironment(fn (): string => 'testing');

            (new AppServiceProvider($this->app))->boot();

            URL::forceScheme(null);
            URL::useOrigin(null);
        }
    }
}
