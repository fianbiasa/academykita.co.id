<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Services\Kirim\KirimPushNotifier;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Snippet notifikasi dorong kirim.id pada template akar.
 *
 * Sumber: https://panduan.kirim.id/notif/memulai/pasang-manual
 */
class PushSnippetTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'kita-akademi';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function snippet_tidak_dirender_selama_kode_situs_kosong(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee(KirimPushNotifier::SCRIPT_URL, false);
    }

    #[Test]
    public function snippet_dirender_dengan_kode_situs_dari_pengaturan(): void
    {
        app(SettingStore::class)->set(KirimPushNotifier::SITE_SETTING, self::SITE);

        $response = $this->get('/')->assertOk();

        $response->assertSee(KirimPushNotifier::SCRIPT_URL, false);
        $response->assertSee('data-site="'.self::SITE.'"', false);
    }

    /**
     * Kode situs kini ikut dirender ke atribut HTML. Blade yang menjadi
     * pertahanan sebenarnya, tetapi menolak tempelan tag utuh mencegah
     * Owner bingung kenapa snippet-nya tidak jalan.
     */
    #[Test]
    public function tag_script_utuh_ditolak_sebagai_kode_situs(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/admin/integrasi', [
                'integration' => ['kirim' => [
                    'notif_site' => '<script src="https://app.kirim.id/notif/push.js"></script>',
                ]],
            ])
            ->assertSessionHasErrors('integration.kirim.notif_site');

        $this->assertSame('', app(SettingStore::class)->get(KirimPushNotifier::SITE_SETTING));
    }

    /**
     * Berkas service worker ikut dalam repositori, bukan diunggah langsung
     * ke server: yang hanya ada di server akan hilang pada pemasangan ulang
     * berikutnya, dan notifikasi diam-diam berhenti bekerja.
     */
    #[Test]
    public function berkas_service_worker_ikut_dalam_repositori(): void
    {
        $this->assertFileExists(public_path(KirimPushNotifier::SERVICE_WORKER));
    }

    /**
     * Berkas ini hanya bisa diunduh dari dasbor kirim.id yang menuntut
     * login. Mengambilnya tanpa sesi mengembalikan halaman login — HTML
     * 5 KB yang mendarat dengan nama berakhiran .js. Peramban menolak
     * mendaftarkannya, tetapi pemeriksa kirim.id tetap melihat ada berkas
     * di sana, sehingga dasbor hijau sementara notifikasi tidak pernah
     * sampai. Tes ini menangkap berkas yang salah unduh.
     */
    #[Test]
    public function berkas_service_worker_berisi_javascript_bukan_halaman_login(): void
    {
        $contents = (string) file_get_contents(public_path(KirimPushNotifier::SERVICE_WORKER));

        $this->assertStringContainsString('importScripts(', $contents);
        $this->assertStringNotContainsString('<!DOCTYPE', $contents);
        $this->assertStringNotContainsString('<html', $contents);
    }

    #[Test]
    public function halaman_integrasi_melaporkan_service_worker_terpasang(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/integrasi')
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('pushServiceWorkerInstalled', true)
                ->where('pushServiceWorkerUrl', url('/'.KirimPushNotifier::SERVICE_WORKER)),
            );
    }
}
