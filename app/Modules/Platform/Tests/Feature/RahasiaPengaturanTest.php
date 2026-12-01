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
use Illuminate\Support\Facades\Crypt;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Kunci rahasia tidak boleh bocor maupun rusak lewat halaman
 * Pengaturan Sistem.
 *
 * Bug ini mematikan seluruh email produksi DUA KALI. Gejalanya tidak
 * pernah menunjuk ke sini: penyedia membalas "401 Invalid or revoked
 * API key", seolah kuncinya dicabut — padahal kuncinya sendiri yang
 * dirusak aplikasi, satu lapis enkripsi setiap kali halaman Pengaturan
 * Sistem disimpan.
 */
class RahasiaPengaturanTest extends TestCase
{
    use RefreshDatabase;

    private const KUNCI = 'api_kirim00000000000000000000000000000000';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    #[Test]
    public function halaman_pengaturan_tidak_memuat_kunci_rahasia(): void
    {
        app(SettingStore::class)->setSecret('integration.kirim.api_key', self::KUNCI);

        $this->actingAs($this->owner())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertInertia(function ($page): void {
                $semua = json_encode($page->toArray()['props']['groups'] ?? []);

                $this->assertStringNotContainsString('integration.kirim.api_key', (string) $semua);
                $this->assertStringNotContainsString(self::KUNCI, (string) $semua);
            });
    }

    /**
     * Pagar yang sebenarnya. Tanpa ini, menyimpan halaman Pengaturan
     * Sistem menambah satu lapis enkripsi pada setiap kunci API — dan
     * email berhenti terkirim tanpa seorang pun tahu sebabnya.
     */
    #[Test]
    public function menyimpan_pengaturan_tidak_dapat_menyentuh_kunci_rahasia(): void
    {
        app(SettingStore::class)->setSecret('integration.kirim.api_key', self::KUNCI);

        $this->actingAs($this->owner())
            ->put(route('admin.settings.update'), [
                'settings' => ['integration.kirim.api_key' => 'dirusak'],
            ])
            ->assertSessionHasErrors('settings.integration.kirim.api_key');

        $this->assertSame(
            self::KUNCI,
            app(SettingStore::class)->get('integration.kirim.api_key'),
        );
    }

    #[Test]
    public function pengaturan_biasa_tetap_dapat_disimpan(): void
    {
        $this->actingAs($this->owner())
            ->put(route('admin.settings.update'), [
                'settings' => ['contact.email' => 'baru@academykita.co.id'],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'baru@academykita.co.id',
            app(SettingStore::class)->get('contact.email'),
        );
    }

    /**
     * setSecret() mengenkripsi apa pun keadaan barisnya.
     *
     * set() hanya mengenkripsi bila barisnya SUDAH bertanda rahasia, dan
     * baris yang baru pertama kali disimpan belum — sehingga kunci API
     * untuk integrasi baru tersimpan polos tanpa gejala apa pun.
     */
    #[Test]
    public function kunci_integrasi_baru_tersimpan_terenkripsi(): void
    {
        app(SettingStore::class)->setSecret('integration.baru.api_key', 'rahasia-sekali');

        $baris = Setting::where('key', 'integration.baru.api_key')->firstOrFail();

        $this->assertTrue((bool) $baris->is_secret);
        $this->assertNotSame('rahasia-sekali', $baris->value);
        $this->assertSame('rahasia-sekali', Crypt::decryptString((string) $baris->value));
    }

    // --- Perintah pemulihan -------------------------------------------

    #[Test]
    public function perintah_memulihkan_kunci_yang_terenkripsi_berlapis(): void
    {
        $berlapis = Crypt::encryptString(Crypt::encryptString(Crypt::encryptString(self::KUNCI)));

        Setting::where('key', 'integration.kirim.api_key')
            ->update(['is_secret' => true, 'value' => $berlapis]);

        $this->artisan('platform:repair-secrets')->assertSuccessful();

        $this->assertSame(
            self::KUNCI,
            app(SettingStore::class)->get('integration.kirim.api_key'),
        );
    }

    #[Test]
    public function perintah_tidak_menyentuh_kunci_yang_sudah_benar(): void
    {
        app(SettingStore::class)->setSecret('integration.kirim.api_key', self::KUNCI);

        $this->artisan('platform:repair-secrets')->assertSuccessful();

        $this->assertSame(
            self::KUNCI,
            app(SettingStore::class)->get('integration.kirim.api_key'),
        );
    }

    #[Test]
    public function dry_run_tidak_mengubah_apa_pun(): void
    {
        $berlapis = Crypt::encryptString(Crypt::encryptString(self::KUNCI));

        Setting::where('key', 'integration.kirim.api_key')
            ->update(['is_secret' => true, 'value' => $berlapis]);

        $this->artisan('platform:repair-secrets --dry-run')->assertSuccessful();

        $this->assertSame(
            $berlapis,
            Setting::where('key', 'integration.kirim.api_key')->value('value'),
        );
    }
}
