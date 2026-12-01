<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Contracts\WhatsAppSender;
use App\Modules\Platform\Enums\WhatsAppStatus;
use App\Modules\Platform\Exceptions\WaSendRequestFailed;
use App\Modules\Platform\Models\WhatsAppMessage;
use App\Modules\Platform\Services\WaSend\NomorWhatsApp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim satu pesan WhatsApp di latar belakang.
 *
 * Setara SendKirimEmail dan bekerja dengan cara yang sama, dengan satu
 * perbedaan penting: WaSend TIDAK menyediakan kunci idempotensi. Pada
 * email, penangkal kiriman ganda ada di sisi kirim.id; di sini ia harus
 * ada di sisi KITA, berupa indeks unik pada kolom `idempotency_key`.
 *
 * Tanpa itu, satu percobaan ulang antrean — misalnya karena worker mati
 * di tengah jalan — mengirim pesan kedua ke nomor yang sama. Bagi
 * peserta, itu dua pemberitahuan identik; bagi kode OTP, itu dua kode
 * berbeda yang keduanya tampak sah.
 */
class SendWhatsApp implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /**
     * Jeda bertambah. Batas laju WaSend adalah 20 pesan per menit per
     * nomor, sehingga percobaan pertama sengaja menunggu lebih dari satu
     * menit.
     *
     * @var list<int>
     */
    public array $backoff = [90, 300, 900];

    public function __construct(
        public readonly string $to,
        public readonly string $text,
        public readonly ?string $purpose = null,
        public readonly ?string $idempotencyKey = null,
        public readonly ?string $relatedType = null,
        public readonly ?int $relatedId = null,
    ) {}

    public function handle(WhatsAppSender $sender): void
    {
        if ($this->sudahPernahTerkirim()) {
            return;
        }

        if (! $sender->isConfigured()) {
            /*
             * `warning`, bukan `info`. Produksi berjalan dengan
             * LOG_LEVEL=warning, dan inilah keadaan yang PALING perlu
             * terlihat: setiap pesan dibuang diam-diam, dan yang dilihat
             * operator hanyalah berkas log yang kosong.
             */
            Log::warning('WhatsApp dilewati: integrasi WaSend belum aktif.', [
                'to' => $this->to,
                'purpose' => $this->purpose,
            ]);

            $this->catat(null, WhatsAppStatus::Skipped);

            return;
        }

        try {
            $messageId = $sender->send($this->to, $this->text);

            $this->catat($messageId, WhatsAppStatus::Sent);
        } catch (WaSendRequestFailed $exception) {
            if ($exception->isPermanent()) {
                Log::warning('WhatsApp ditolak WaSend dan tidak diulang.', [
                    'to' => $this->to,
                    'purpose' => $this->purpose,
                    'status' => $exception->statusCode,
                    'message' => $exception->getMessage(),
                ]);

                $this->catat(null, WhatsAppStatus::Failed, $exception->getMessage());
                $this->fail($exception);

                return;
            }

            // 429 dan 5xx: layanannya sedang terganggu atau kita terlalu
            // cepat. Keduanya pulih dengan menunggu.
            if ($exception->retryAfter !== null) {
                $this->release($exception->retryAfter);

                return;
            }

            throw $exception;
        }
    }

    /**
     * Pernahkah pesan dengan kunci yang sama berhasil dikirim?
     *
     * Diperiksa sebelum menyentuh WaSend sama sekali, bukan setelahnya:
     * permintaan yang sudah berhasil tidak boleh diulang hanya karena
     * job-nya dijalankan dua kali.
     */
    private function sudahPernahTerkirim(): bool
    {
        if ($this->idempotencyKey === null) {
            return false;
        }

        return WhatsAppMessage::query()
            ->where('idempotency_key', $this->idempotencyKey)
            ->whereIn('status', [
                WhatsAppStatus::Sent->value,
                WhatsAppStatus::Delivered->value,
                WhatsAppStatus::Read->value,
            ])
            ->exists();
    }

    private function catat(?string $messageId, WhatsAppStatus $status, ?string $alasan = null): void
    {
        try {
            WhatsAppMessage::create([
                'to' => NomorWhatsApp::baku($this->to) ?? $this->to,
                'purpose' => $this->purpose,
                'provider_message_id' => $messageId,
                'status' => $status,
                'failure_reason' => $alasan,
                'idempotency_key' => $this->idempotencyKey,
                'related_type' => $this->relatedType,
                'related_id' => $this->relatedId,
            ]);
        } catch (QueryException $e) {
            /*
             * Tabrakan indeks unik berarti job kembarannya sudah menang
             * lebih dulu. Pesannya sudah terkirim sekali dan tercatat
             * sekali — persis yang diinginkan — jadi tidak ada yang
             * perlu dilakukan selain tidak menjatuhkan job ini.
             */
            Log::warning('Jejak WhatsApp tidak dicatat: kunci idempotensi sudah ada.', [
                'idempotency_key' => $this->idempotencyKey,
            ]);
        }
    }
}
