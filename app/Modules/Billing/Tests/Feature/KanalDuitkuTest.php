<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\Duitku\DuitkuClient;
use App\Modules\Billing\Services\Duitku\KanalDuitku;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Metode pembayaran Duitku yang ditawarkan kepada peserta.
 *
 * Sumber: https://docs.duitku.com/api/id/#get-payment-method
 *
 * Duitku mengaktifkan lusinan kanal di satu akun merchant. Yang dijaga di
 * sini adalah bahwa peserta HANYA melihat yang dipilih admin — dan bahwa
 * kanal di luar daftar itu ditolak, bukan sekadar tidak ditampilkan.
 */
class KanalDuitkuTest extends TestCase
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
                    ['paymentMethod' => 'VC', 'paymentName' => 'CREDIT CARD'],
                ],
            ]),
            'api-sandbox.duitku.com/*' => Http::response([
                'paymentUrl' => 'https://app-sandbox.duitku.com/redirect?ref=abc',
                'reference' => 'REF123',
            ]),
        ]);
    }

    private function tagihanDuitku(): Payment
    {
        return Payment::factory()->create([
            'provider' => PaymentProvider::Duitku,
            'total_amount' => 5_000_000,
            'user_id' => User::factory()->participant()->create()->id,
        ]);
    }

    #[Test]
    public function tanpa_pilihan_admin_tidak_ada_kanal_yang_ditawarkan(): void
    {
        $this->jawabDaftar();

        $this->assertSame([], app(KanalDuitku::class)->ditawarkan(5_000_000));
    }

    /**
     * Irisan, bukan sekadar daftar admin. Kanal yang sudah dinonaktifkan
     * di Duitku akan gagal saat dipakai, dan peserta baru mengetahuinya
     * setelah terlanjur memilih.
     */
    #[Test]
    public function kanal_pilihan_admin_yang_tidak_lagi_aktif_ikut_disaring(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC', 'SUDAH_MATI']);
        $this->jawabDaftar();

        $ditawarkan = app(KanalDuitku::class)->ditawarkan(5_000_000);

        $this->assertSame(['BC'], array_keys($ditawarkan));
        $this->assertSame('BCA VA', $ditawarkan['BC']['label']);
    }

    /**
     * Daftar kanal adalah pelengkap, bukan syarat membayar. Duitku yang
     * sedang tidak dapat dihubungi tidak boleh menutup jalan pembayaran.
     */
    #[Test]
    public function duitku_yang_gagal_dihubungi_tidak_menutup_jalan_bayar(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC']);

        Http::fake([
            'sandbox.duitku.com/*' => Http::response(['Message' => 'Server sibuk'], 500),
        ]);

        $this->assertSame([], app(KanalDuitku::class)->ditawarkan(5_000_000));
    }

    #[Test]
    public function peserta_hanya_melihat_kanal_yang_dipilih_admin(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC', 'OV']);
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();

        $this->actingAs($payment->payer)
            ->get(route('peserta.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kanal.0.value', 'BC')
                ->where('kanal.1.value', 'OV')
                ->count('kanal', 2)
                ->etc());
    }

    #[Test]
    public function memilih_kanal_menyimpannya_pada_tagihan(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC']);
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.channel', $payment), ['kanal' => 'BC'])
            ->assertSessionHasNoErrors();

        $payment->refresh();

        $this->assertSame('BC', $payment->method);
        $this->assertSame('BCA VA', $payment->method_label);
    }

    /**
     * Pagar yang sebenarnya. Tanpa ini peserta dapat mengirim kode kanal
     * mana pun — termasuk yang sengaja tidak ditawarkan lembaga karena
     * biayanya lebih mahal.
     */
    #[Test]
    public function kanal_di_luar_daftar_ditolak(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC']);
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.channel', $payment), ['kanal' => 'VC'])
            ->assertSessionHasErrors('kanal');

        $this->assertSame('', (string) $payment->refresh()->method);
    }

    #[Test]
    public function tagihan_orang_lain_tidak_dapat_diubah_kanalnya(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC']);
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('peserta.payments.channel', $payment), ['kanal' => 'BC'])
            ->assertForbidden();
    }

    /**
     * Kanal yang dipilih harus benar-benar sampai ke Duitku. Tanpa field
     * ini peserta tetap mendarat di halaman pilihan Duitku, dan seluruh
     * pengaturan admin tidak berarti apa-apa.
     */
    /**
     * Logo dan biayanya ikut dikirim. "BC" tidak berarti apa-apa bagi
     * peserta; logo BCA dikenali tanpa dibaca, dan biaya layanan berhak
     * diketahui sebelum memilih, bukan setelah mendarat di Duitku.
     */
    #[Test]
    public function logo_dan_biaya_kanal_ikut_dikirim(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC']);
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();

        $this->actingAs($payment->payer)
            ->get(route('peserta.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kanal.0.logo', 'https://images.duitku.com/BC.PNG')
                ->where('kanal.0.fee', 4000)
                ->etc());
    }

    #[Test]
    public function kanal_terpilih_dikirim_ke_duitku(): void
    {
        app(SettingStore::class)->set(KanalDuitku::SETTING, ['BC']);
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();
        $payment->update(['method' => 'BC', 'method_label' => 'BCA VA']);

        $this->actingAs($payment->payer)->get(route('peserta.payments.show', $payment));

        Http::assertSent(
            fn ($request): bool => str_contains($request->url(), 'createInvoice')
                && ($request->data()['paymentMethod'] ?? null) === 'BC',
        );
    }

    #[Test]
    public function tanpa_kanal_terpilih_duitku_menampilkan_pilihannya_sendiri(): void
    {
        $this->jawabDaftar();

        $payment = $this->tagihanDuitku();

        $this->actingAs($payment->payer)->get(route('peserta.payments.show', $payment));

        Http::assertSent(
            fn ($request): bool => str_contains($request->url(), 'createInvoice')
                && ! array_key_exists('paymentMethod', $request->data()),
        );
    }
}
