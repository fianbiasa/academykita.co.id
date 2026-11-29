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
     * Berkas service worker harus diunduh dari dasbor kirim.id — isinya
     * tidak didokumentasikan. Halaman integrasi memberi tahu Owner ketika
     * berkas itu belum ada, karena tanpanya snippet di atas tidak berguna.
     */
    #[Test]
    public function halaman_integrasi_melaporkan_service_worker_yang_belum_ada(): void
    {
        $path = public_path(KirimPushNotifier::SERVICE_WORKER);

        $this->assertFileDoesNotExist($path, 'Tes ini mengandaikan berkasnya belum terpasang.');

        $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/integrasi')
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('pushServiceWorkerInstalled', false)
                ->where('pushServiceWorkerUrl', url('/'.KirimPushNotifier::SERVICE_WORKER)),
            );
    }

    #[Test]
    public function halaman_integrasi_mengenali_service_worker_yang_sudah_terpasang(): void
    {
        $path = public_path(KirimPushNotifier::SERVICE_WORKER);

        file_put_contents($path, '// berkas uji');

        try {
            $this->actingAs(User::factory()->owner()->create())
                ->get('/admin/integrasi')
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->where('pushServiceWorkerInstalled', true),
                );
        } finally {
            @unlink($path);
        }
    }
}
