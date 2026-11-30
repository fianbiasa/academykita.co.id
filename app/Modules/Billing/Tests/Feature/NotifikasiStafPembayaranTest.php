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
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tim KITA diberi tahu setiap ada tagihan yang lunas.
 *
 * Sebelum ini, uang masuk tanpa sepengetahuan siapa pun di KITA. Peserta
 * menerima e-tiket atau konfirmasinya sendiri, tetapi tidak ada satu pun
 * pesan yang menuju staf — satu-satunya cara mengetahuinya adalah membuka
 * halaman pembayaran dan memeriksanya sendiri.
 */
class NotifikasiStafPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private const ALAMAT_RESMI = 'kindoacademy@gmail.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        Http::fake(['api.kirim.id/*' => Http::response(['ok' => true])]);
    }

    /**
     * Perekam surat.
     *
     * `email_messages` hanya mencatat pengiriman — alamat, subjek, status
     * — tanpa isinya, dan penangkal kiriman ganda berada di sisi kirim.id
     * lewat kunci idempotensi. Keduanya hanya dapat diperiksa pada
     * kontraknya sendiri.
     *
     * @return object{calls: list<array<string, mixed>>}
     */
    private function recordMail(): object
    {
        $recorder = new class implements OperationalMail
        {
            /** @var list<array<string, mixed>> */
            public array $calls = [];

            public function queue(
                string $to,
                string $subject,
                string $heading,
                string $view,
                array $data = [],
                ?string $actionUrl = null,
                ?string $actionLabel = null,
                ?string $idempotencyKey = null,
                array $metadata = [],
                ?string $purpose = null,
                ?object $related = null,
            ): void {
                $this->calls[] = compact('to', 'subject', 'view', 'data', 'idempotencyKey', 'purpose');
            }
        };

        $this->app->instance(OperationalMail::class, $recorder);

        return $recorder;
    }

    /**
     * @param  object{calls: list<array<string, mixed>>}  $recorder
     * @return list<array<string, mixed>>
     */
    private function staffMail(object $recorder): array
    {
        return array_values(array_filter(
            $recorder->calls,
            fn (array $call): bool => $call['purpose'] === 'payment.staff',
        ));
    }

    private function lunas(PaymentProvider $provider = PaymentProvider::Manual): Payment
    {
        $payment = Payment::factory()->create([
            'status' => PaymentStatus::Paid,
            'provider' => $provider,
            'paid_at' => now(),
        ]);

        PaymentSucceeded::dispatch($payment);

        return $payment;
    }

    #[Test]
    public function tagihan_lunas_mengabari_alamat_resmi_lembaga(): void
    {
        $payment = $this->lunas();

        $this->assertDatabaseHas('email_messages', [
            'to' => self::ALAMAT_RESMI,
            'purpose' => 'payment.staff',
        ]);

        $this->assertDatabaseHas('email_messages', [
            'purpose' => 'payment.staff',
            'subject' => "Pembayaran lunas: {$payment->invoice_number}",
        ]);
    }

    /**
     * Pembayaran lewat gateway justru yang paling mudah terlewat: tidak
     * ada bukti transfer yang menunggu persetujuan, sehingga tidak ada
     * apa pun yang menumpuk di layar staf sebagai pengingat.
     */
    #[Test]
    public function pembayaran_lewat_gateway_juga_mengabari_staf(): void
    {
        $this->lunas(PaymentProvider::Duitku);

        $this->assertDatabaseHas('email_messages', [
            'to' => self::ALAMAT_RESMI,
            'purpose' => 'payment.staff',
        ]);
    }

    /**
     * Pagar yang sebenarnya. Callback Duitku dikirim ulang bila balasan
     * pertama tidak sampai; tanpa kunci idempotensi, setiap pengiriman
     * ulang melahirkan satu email lagi untuk uang yang sama.
     */
    #[Test]
    public function setiap_email_membawa_kunci_idempotensi_tagihannya(): void
    {
        $recorder = $this->recordMail();
        $payment = $this->lunas(PaymentProvider::Duitku);

        PaymentSucceeded::dispatch($payment);
        PaymentSucceeded::dispatch($payment);

        $surat = $this->staffMail($recorder);

        $this->assertCount(3, $surat, 'Setiap callback memang memanggil pengirim.');

        foreach ($surat as $satu) {
            $this->assertSame("staff-payment-{$payment->id}", $satu['idempotencyKey']);
        }
    }

    /**
     * Apa yang dibeli ikut disebutkan, dibaca dari invoice objeknya
     * sendiri lewat kontrak Invoiceable — Billing tidak boleh mengimpor
     * modul Event hanya demi menyusun satu baris email.
     */
    #[Test]
    public function email_menyebutkan_apa_yang_dibeli(): void
    {
        $event = Event::factory()->create(['title' => 'Seminar K3 Konstruksi']);
        $registration = EventRegistration::factory()->for($event)->create();

        $payment = Payment::factory()->create([
            'payable_type' => $registration->getMorphClass(),
            'payable_id' => $registration->getKey(),
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        $recorder = $this->recordMail();

        PaymentSucceeded::dispatch($payment);

        $surat = $this->staffMail($recorder);

        $this->assertCount(1, $surat);
        $this->assertStringContainsString(
            'Seminar K3 Konstruksi',
            (string) $surat[0]['data']['details']['Untuk'],
        );
    }

    /**
     * Tanpa alamat resmi, tidak ada tujuan yang masuk akal. Diam lebih
     * baik daripada antrean email yang gagal terkirim selamanya.
     */
    #[Test]
    public function tanpa_alamat_resmi_tidak_ada_email_yang_diantre(): void
    {
        app(SettingStore::class)->set('contact.email', '');

        $this->lunas();

        $this->assertDatabaseMissing('email_messages', ['purpose' => 'payment.staff']);
    }

    /**
     * Email staf tidak boleh menggantikan email ke pembayarnya sendiri.
     */
    #[Test]
    public function pembayar_tetap_menerima_emailnya_sendiri(): void
    {
        $payer = User::factory()->participant()->create();

        $payment = Payment::factory()->create([
            'user_id' => $payer->id,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        PaymentSucceeded::dispatch($payment);

        $this->assertDatabaseHas('email_messages', [
            'to' => self::ALAMAT_RESMI,
            'purpose' => 'payment.staff',
        ]);
    }
}
