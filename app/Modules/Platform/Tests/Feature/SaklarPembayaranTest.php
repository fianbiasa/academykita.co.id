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
use App\Modules\Platform\Models\Setting;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Saklar cara pembayaran dan kredensial QRIS di halaman Integrasi.
 *
 * Yang dijaga di sini bukan penyimpanannya, melainkan dua kesalahan yang
 * akibatnya tidak terlihat sampai seorang peserta gagal membayar:
 * menyimpan halaman tanpa saklarnya ikut terkirim, dan mematikan seluruh
 * cara pembayaran sekaligus.
 */
class SaklarPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private const KUNCI_QRIS = 'kunci-api-qris-uji';

    private const SECRET_QRIS = 'webhook-secret-qris-uji';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function simpan(array $payload): TestResponse
    {
        return $this->actingAs(User::factory()->owner()->create())
            ->put('/admin/integrasi', $payload);
    }

    #[Test]
    public function bawaannya_seluruh_cara_pembayaran_menyala(): void
    {
        $settings = app(SettingStore::class);

        $this->assertTrue((bool) $settings->get('integration.manual.enabled'));
        $this->assertTrue((bool) $settings->get('integration.duitku.enabled'));
        $this->assertTrue((bool) $settings->get('integration.qris.enabled'));
    }

    #[Test]
    public function saklar_dapat_dimatikan_satu_per_satu(): void
    {
        $this->simpan([
            'integration' => [
                'manual' => ['enabled' => '1'],
                'duitku' => ['enabled' => '0'],
                'qris' => ['enabled' => '1'],
            ],
        ])->assertSessionHasNoErrors();

        $settings = app(SettingStore::class);

        $this->assertTrue((bool) $settings->get('integration.manual.enabled'));
        $this->assertFalse((bool) $settings->get('integration.duitku.enabled'));
        $this->assertTrue((bool) $settings->get('integration.qris.enabled'));
    }

    /**
     * Mematikan semuanya membuat setiap pendaftaran berakhir pada halaman
     * tanpa satu pun tombol bayar.
     */
    #[Test]
    public function seluruh_saklar_tidak_boleh_dimatikan_sekaligus(): void
    {
        $this->simpan([
            'integration' => [
                'manual' => ['enabled' => '0'],
                'duitku' => ['enabled' => '0'],
                'qris' => ['enabled' => '0'],
            ],
        ])->assertSessionHasErrors('integration.manual.enabled');

        $this->assertTrue(
            (bool) app(SettingStore::class)->get('integration.manual.enabled'),
            'Saklar yang ditolak tidak boleh ikut tersimpan.',
        );
    }

    /**
     * Permintaan yang hanya membawa sebagian kolom — seperti yang
     * dilakukan formulir lain di halaman yang sama — tidak boleh
     * mematikan pembayaran yang sedang menyala.
     */
    #[Test]
    public function saklar_yang_tidak_dikirim_tidak_berubah(): void
    {
        app(SettingStore::class)->set('integration.duitku.enabled', '0');

        $this->simpan([
            'integration' => ['kirim' => ['from_name' => 'KITA']],
        ])->assertSessionHasNoErrors();

        $settings = app(SettingStore::class);

        $this->assertTrue((bool) $settings->get('integration.manual.enabled'));
        $this->assertFalse(
            (bool) $settings->get('integration.duitku.enabled'),
            'Saklar yang sudah mati tidak boleh menyala sendiri.',
        );
    }

    // --- Kredensial QRIS ----------------------------------------------------

    #[Test]
    public function kredensial_qris_tersimpan_terenkripsi(): void
    {
        $this->simpan([
            'integration' => [
                'manual' => ['enabled' => '1'],
                'qris' => [
                    'api_key' => self::KUNCI_QRIS,
                    'webhook_secret' => self::SECRET_QRIS,
                    'base_url' => 'https://qris.academykita.co.id/api/v1',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $settings = app(SettingStore::class);

        $this->assertSame(self::KUNCI_QRIS, $settings->get('integration.qris.api_key'));
        $this->assertSame(self::SECRET_QRIS, $settings->get('integration.qris.webhook_secret'));

        /*
         * Nilai mentah di basis data tidak boleh terbaca. Kunci API yang
         * tersimpan polos tidak menunjukkan gejala apa pun sampai
         * seseorang membaca basis datanya.
         */
        $baris = Setting::where('key', 'integration.qris.api_key')->firstOrFail();

        $this->assertTrue((bool) $baris->is_secret);
        $this->assertNotSame(self::KUNCI_QRIS, $baris->getRawOriginal('value'));
    }

    /**
     * Kolom rahasia yang dikosongkan berarti "biarkan apa adanya".
     * Tanpa aturan ini, menyimpan perubahan kecil akan menghapus kunci
     * yang sudah terpasang.
     */
    #[Test]
    public function mengosongkan_kolom_rahasia_tidak_menghapus_kunci_qris(): void
    {
        $settings = app(SettingStore::class);
        $settings->setSecret('integration.qris.api_key', self::KUNCI_QRIS);
        $settings->setSecret('integration.qris.webhook_secret', self::SECRET_QRIS);

        $this->simpan([
            'integration' => [
                'manual' => ['enabled' => '1'],
                'qris' => ['api_key' => '', 'webhook_secret' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(self::KUNCI_QRIS, $settings->get('integration.qris.api_key'));
        $this->assertSame(self::SECRET_QRIS, $settings->get('integration.qris.webhook_secret'));
    }

    #[Test]
    public function halaman_integrasi_tidak_pernah_mengirim_balik_kunci_qris(): void
    {
        app(SettingStore::class)->setSecret('integration.qris.api_key', self::KUNCI_QRIS);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/integrasi')
            ->assertOk();

        $response->assertDontSee(self::KUNCI_QRIS, false);

        /*
         * Props dibaca langsung, bukan lewat assertInertia: kunci
         * pengaturannya sendiri mengandung titik, sedangkan penelusuran
         * fluent memperlakukan titik sebagai pemisah jalur.
         */
        $props = $response->viewData('page')['props'];

        $this->assertTrue($props['secrets']['integration.qris.api_key']);
        $this->assertSame('1', $props['settings']['integration.qris.enabled']);
        $this->assertArrayNotHasKey('integration.qris.api_key', $props['settings']);
    }

    #[Test]
    public function alamat_api_qris_harus_berupa_url(): void
    {
        $this->simpan([
            'integration' => [
                'manual' => ['enabled' => '1'],
                'qris' => ['base_url' => 'bukan-url'],
            ],
        ])->assertSessionHasErrors('integration.qris.base_url');
    }
}
