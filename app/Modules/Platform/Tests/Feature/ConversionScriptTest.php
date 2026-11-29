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
use App\Modules\Platform\Services\Kirim\KirimConversionTracker;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Skrip pelacakan konversi kirim.id pada template akar.
 *
 * Sumber: https://panduan.kirim.id/email/laporan/pelacakan-konversi
 */
class ConversionScriptTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'kt_ujicoba123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function skrip_tidak_dirender_selama_kode_belum_diisi(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee(KirimConversionTracker::SCRIPT_URL, false);
    }

    #[Test]
    public function skrip_dirender_dengan_kode_dari_pengaturan(): void
    {
        app(SettingStore::class)->set(KirimConversionTracker::KEY_SETTING, self::KEY);

        $response = $this->get('/')->assertOk();

        $response->assertSee(KirimConversionTracker::SCRIPT_URL, false);
        $response->assertSee('data-key="'.self::KEY.'"', false);
        $response->assertDontSee('data-domain', false);
    }

    #[Test]
    public function domain_ikut_dirender_hanya_bila_diisi(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(KirimConversionTracker::KEY_SETTING, self::KEY);
        $settings->set(KirimConversionTracker::DOMAIN_SETTING, '.academykita.co.id');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-domain=".academykita.co.id"', false);
    }

    /**
     * Yang disimpan hanyalah kodenya, bukan potongan HTML. Tanpa penjagaan
     * ini, kolom pengaturan menjadi jalan masuk skrip pihak ketiga mana pun
     * ke setiap halaman situs.
     */
    #[Test]
    public function potongan_html_ditolak_sebagai_kode_pelacakan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/admin/integrasi', [
                'integration' => ['kirim' => [
                    'tracking_key' => '"><script>alert(1)</script>',
                ]],
            ])
            ->assertSessionHasErrors('integration.kirim.tracking_key');

        $this->assertSame('', app(SettingStore::class)->get(KirimConversionTracker::KEY_SETTING));
    }

    #[Test]
    public function kode_yang_sah_tersimpan_lewat_halaman_integrasi(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/admin/integrasi', [
                'integration' => ['kirim' => ['tracking_key' => self::KEY]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(self::KEY, app(SettingStore::class)->get(KirimConversionTracker::KEY_SETTING));
    }
}
