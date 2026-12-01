<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Billing\Services\Duitku\DuitkuClient;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Daftar kanal Duitku yang dibaca halaman Pengaturan Integrasi.
 *
 * Yang dijaga di sini adalah logonya. Tanpa logo, yang tampil di halaman
 * pengaturan hanyalah kode dua huruf — "I1", "M2", "NQ" — dan pemilik
 * mencentang bank tanpa tahu bank mana. Duitku sudah mengirimkan
 * `paymentImage` di jawabannya; yang pernah terjadi adalah jawaban itu
 * dibuang di controller sebelum sampai ke antarmuka.
 */
class DaftarKanalDuitkuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        $settings = app(SettingStore::class);
        $settings->set(DuitkuClient::MERCHANT_CODE_SETTING, 'DS12345');
        $settings->setSecret(DuitkuClient::API_KEY_SETTING, 'kunci-uji');
        $settings->set(DuitkuClient::SANDBOX_SETTING, '1');
    }

    private function jawabDaftar(): void
    {
        Http::fake([
            'sandbox.duitku.com/webapi/api/merchant/paymentmethod/getpaymentmethod' => Http::response([
                'paymentFee' => [
                    [
                        'paymentMethod' => 'BC',
                        'paymentName' => 'BCA VA',
                        'paymentImage' => 'https://images.duitku.com/BC.PNG',
                        'totalFee' => '4000',
                    ],
                    ['paymentMethod' => 'OV', 'paymentName' => 'OVO'],
                ],
            ]),
        ]);
    }

    #[Test]
    public function logo_dan_biaya_tiap_kanal_ikut_dikirim_ke_halaman_pengaturan(): void
    {
        $this->jawabDaftar();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson(route('admin.duitku.channels'))
            ->assertOk()
            ->assertJsonPath('channels.0.value', 'BC')
            ->assertJsonPath('channels.0.label', 'BCA VA')
            ->assertJsonPath('channels.0.logo', 'https://images.duitku.com/BC.PNG')
            ->assertJsonPath('channels.0.fee', 4000);
    }

    /**
     * Kanal tanpa `paymentImage` tetap dikirim, dengan logo null.
     *
     * Antarmuka menjatuhkannya kembali ke kode kanal, bukan ke ikon
     * rusak — jadi hilangnya logo tidak boleh membuat kanalnya ikut
     * hilang dari daftar pilihan.
     */
    #[Test]
    public function kanal_tanpa_logo_tetap_masuk_daftar(): void
    {
        $this->jawabDaftar();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson(route('admin.duitku.channels'))
            ->assertOk()
            ->assertJsonPath('channels.1.value', 'OV')
            ->assertJsonPath('channels.1.logo', null)
            ->assertJsonCount(2, 'channels');
    }
}
