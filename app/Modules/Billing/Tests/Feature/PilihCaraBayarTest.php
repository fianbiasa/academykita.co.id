<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\Duitku\DuitkuClient;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Peserta memilih cara membayar tagihannya.
 *
 * Sebelum layar ini ada, seluruh tagihan lahir sebagai transfer manual
 * dan tidak ada satu pun jalur kode yang menerbitkan tagihan Duitku —
 * kredensialnya boleh terisi lengkap, pembayaran online tetap mustahil.
 *
 * Penggantiannya tidak menerbitkan tagihan baru: nomor invoice, nominal,
 * dan tenggatnya tetap. Yang berganti hanya caranya.
 */
class PilihCaraBayarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        Http::fake(['api.kirim.id/*' => Http::response(['ok' => true])]);
    }

    /**
     * Stub Http::fake() menumpuk dan yang pertama cocok dipakai, sehingga
     * jawaban Duitku didaftarkan per tes — bukan di setUp — agar tes yang
     * menguji gateway bermasalah tidak kebagian jawaban yang berhasil.
     */
    private function fakeDuitkuSuccess(): void
    {
        Http::fake([
            'api-sandbox.duitku.com/api/merchant/createInvoice' => Http::response([
                'reference' => 'D1234567',
                'paymentUrl' => 'https://app-sandbox.duitku.com/redirect/abc',
                'statusCode' => '00',
            ]),
        ]);
    }

    private function configureDuitku(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(DuitkuClient::MERCHANT_CODE_SETTING, 'DS12345');
        $settings->set(DuitkuClient::API_KEY_SETTING, 'kunci-rahasia-duitku');
        $settings->set(DuitkuClient::SANDBOX_SETTING, '1');
    }

    private function pendingPayment(?User $payer = null): Payment
    {
        $payer ??= User::factory()->participant()->create();

        return Payment::factory()->create([
            'user_id' => $payer->id,
            'status' => PaymentStatus::Pending,
            'provider' => PaymentProvider::Manual,
            'expires_at' => now()->addDay(),
        ]);
    }

    #[Test]
    public function tanpa_kredensial_duitku_hanya_transfer_manual_yang_ditawarkan(): void
    {
        $payment = $this->pendingPayment();

        $this->actingAs($payment->payer)
            ->get(route('peserta.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canChooseProvider', false)
                ->count('providers', 1)
                ->where('providers.0.value', 'manual'));
    }

    #[Test]
    public function dengan_kredensial_duitku_kedua_cara_ditawarkan(): void
    {
        $this->configureDuitku();
        $payment = $this->pendingPayment();

        $this->actingAs($payment->payer)
            ->get(route('peserta.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canChooseProvider', true)
                ->count('providers', 2)
                ->where('currentProvider', 'manual'));
    }

    #[Test]
    public function mengganti_ke_duitku_menerbitkan_tautan_pembayaran(): void
    {
        $this->configureDuitku();
        $this->fakeDuitkuSuccess();
        $payment = $this->pendingPayment();

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku'])
            ->assertRedirect();

        $payment->refresh();

        $this->assertSame(PaymentProvider::Duitku, $payment->provider);

        $this->actingAs($payment->payer)
            ->get(route('peserta.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where(
                'instruction.redirectUrl',
                'https://app-sandbox.duitku.com/redirect/abc',
            ));
    }

    /**
     * Nomor invoice dan nominalnya adalah janji kepada peserta dan sudah
     * tercetak di tagihan. Mengganti cara membayar tidak boleh
     * menerbitkan tagihan baru di belakang punggungnya.
     */
    #[Test]
    public function mengganti_cara_tidak_menerbitkan_tagihan_baru(): void
    {
        $this->configureDuitku();
        $payment = $this->pendingPayment();

        $nomor = $payment->invoice_number;
        $nominal = $payment->total_amount;

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku'])
            ->assertRedirect();

        $payment->refresh();

        $this->assertSame($nomor, $payment->invoice_number);
        $this->assertSame($nominal, $payment->total_amount);
        $this->assertSame(1, Payment::query()->count());
    }

    /**
     * Kembali ke transfer manual harus membuang tautan Duitku. Dua jalan
     * pembayaran yang hidup sekaligus untuk satu tagihan berarti peserta
     * dapat membayar lewat Duitku sementara layarnya menampilkan
     * rekening bank — lalu mengunggah bukti transfer yang tidak pernah
     * ada.
     */
    #[Test]
    public function kembali_ke_manual_membuang_tautan_duitku(): void
    {
        $this->configureDuitku();
        $this->fakeDuitkuSuccess();
        $payment = $this->pendingPayment();

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku']);

        // Tautannya terbit ketika halaman tagihan dibuka, bukan ketika
        // caranya dipilih.
        $this->actingAs($payment->payer)->get(route('peserta.payments.show', $payment));

        $this->assertNotNull($payment->refresh()->payment_url);

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'manual']);

        $payment->refresh();

        $this->assertSame(PaymentProvider::Manual, $payment->provider);
        $this->assertNull($payment->payment_url);
    }

    /**
     * Pagar terhadap kiriman tangan: tanpa kredensial, "duitku" yang
     * dikarang peserta akan menabrak galat dari gateway.
     */
    #[Test]
    public function duitku_ditolak_ketika_kredensialnya_belum_diisi(): void
    {
        $payment = $this->pendingPayment();

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku'])
            ->assertSessionHasErrors('provider');

        $this->assertSame(PaymentProvider::Manual, $payment->refresh()->provider);
    }

    /**
     * Gateway yang sedang bermasalah tidak boleh ikut menjatuhkan halaman
     * tagihan — di sanalah satu-satunya tempat peserta dapat kembali ke
     * transfer manual.
     */
    #[Test]
    public function halaman_tetap_terbuka_ketika_duitku_tidak_dapat_dihubungi(): void
    {
        $this->configureDuitku();
        Http::fake(['api-sandbox.duitku.com/api/merchant/createInvoice' => Http::response([], 503)]);

        $payment = $this->pendingPayment();
        $payment->update(['provider' => PaymentProvider::Duitku]);

        $this->actingAs($payment->payer)
            ->get(route('peserta.payments.show', $payment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('instruction.kind', 'unavailable')
                ->where('canChooseProvider', true));
    }

    #[Test]
    public function tagihan_lunas_tidak_dapat_diganti_caranya(): void
    {
        $this->configureDuitku();
        $payment = $this->pendingPayment();
        $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku'])
            ->assertForbidden();

        $this->assertSame(PaymentProvider::Manual, $payment->refresh()->provider);
    }

    #[Test]
    public function tagihan_kedaluwarsa_tidak_dapat_diganti_caranya(): void
    {
        $this->configureDuitku();
        $payment = $this->pendingPayment();
        $payment->update(['expires_at' => now()->subHour()]);

        $this->actingAs($payment->payer)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku'])
            ->assertForbidden();
    }

    /**
     * Pagar yang sebenarnya: tagihan milik orang lain.
     */
    #[Test]
    public function orang_lain_tidak_dapat_mengganti_cara_bayar_tagihan_bukan_miliknya(): void
    {
        $this->configureDuitku();
        $payment = $this->pendingPayment();
        $penyusup = User::factory()->participant()->create();

        $this->actingAs($penyusup)
            ->post(route('peserta.payments.provider', $payment), ['provider' => 'duitku'])
            ->assertForbidden();

        $this->assertSame(PaymentProvider::Manual, $payment->refresh()->provider);
    }
}
