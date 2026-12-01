<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Kabar lunas lewat WhatsApp.
 *
 * Email konfirmasinya memang terkirim, tetapi email transaksional dari
 * lembaga pelatihan kerap mendarat di tab Promosi. Peserta yang baru saja
 * menekan "bayar" ingin tahu sekarang bahwa uangnya sampai.
 */
class NotifikasiWhatsAppPembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    private function tagihanLunas(?string $phone = '6281234567890'): Payment
    {
        return Payment::factory()->create([
            'user_id' => User::factory()->participant()->create(['phone' => $phone])->id,
        ]);
    }

    #[Test]
    public function pembayar_dikabari_lewat_whatsapp(): void
    {
        $payment = $this->tagihanLunas();

        PaymentSucceeded::dispatch($payment);

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->to === '6281234567890'
                && str_contains($job->text, $payment->invoice_number),
        );
    }

    /**
     * Berlaku untuk kedua cara bayar. Yang lewat gateway justru paling
     * membutuhkannya: tidak ada bukti transfer yang menunggu persetujuan,
     * sehingga tidak ada apa pun yang menandai keberhasilannya.
     */
    #[Test]
    public function pembayar_tanpa_nomor_tidak_menghentikan_apa_pun(): void
    {
        PaymentSucceeded::dispatch($this->tagihanLunas(phone: null));

        Queue::assertNotPushed(SendWhatsApp::class);
    }

    /**
     * Satu tagihan, satu kabar lunas — betapa pun seringnya event-nya
     * terpicu ulang oleh percobaan antrean atau callback gateway ganda.
     */
    #[Test]
    public function kabar_lunas_terikat_pada_tagihannya(): void
    {
        $payment = $this->tagihanLunas();

        PaymentSucceeded::dispatch($payment);

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->idempotencyKey === 'payment-paid-'.$payment->id,
        );
    }
}
