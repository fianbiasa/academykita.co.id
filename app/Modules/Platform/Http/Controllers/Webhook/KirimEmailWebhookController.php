<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Webhook;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Enums\EmailStatus;
use App\Modules\Platform\Models\EmailMessage;
use App\Modules\Platform\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Peristiwa pengiriman email dari kirim.id.
 *
 * Sumber: https://panduan.kirim.id/email/developer/webhook
 *   Header      : X-Kirim-Signature (hex HMAC-SHA256 huruf kecil atas body mentah)
 *   Peristiwa   : delivered, bounce, complaint, open, click, unsubscribe
 *   Payload     : event, message_id, occurred_at (selalu ada); to, channel,
 *                 campaign_id, metadata; url (click); reason (bounce)
 *   Percobaan ulang: 30, 60, 90, 120 detik, maksimal 5 kali
 *   Harus dijawab 2xx dalam 10 detik
 *
 * Peristiwa dapat datang lebih dari sekali dan tidak berurutan, sehingga
 * deduplikasi memakai kombinasi message_id + event + occurred_at seperti
 * disarankan dokumentasinya.
 *
 * Catatan: seluruh email kita bertipe transactional, yang dikirim tanpa
 * pelacakan — `open` dan `click` tidak akan pernah muncul.
 */
class KirimEmailWebhookController
{
    public const SECRET_SETTING = 'integration.kirim.email_webhook_secret';

    public function __construct(private readonly SettingStore $settings) {}

    public function __invoke(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $secret = $this->settings->get(self::SECRET_SETTING);

        if (! is_string($secret) || $secret === '') {
            Log::warning('Webhook email kirim.id ditolak: secret belum dikonfigurasi.');

            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 503);
        }

        if (! hash_equals(
            hash_hmac('sha256', $raw, $secret),
            (string) $request->header('X-Kirim-Signature', ''),
        )) {
            WebhookEvent::create([
                'provider' => 'kirim-email',
                'event' => null,
                'payload' => ['raw_length' => strlen($raw)],
                'ip_address' => $request->ip(),
                'status' => 'rejected_invalid',
            ]);

            return response()->json(['message' => 'Tanda tangan tidak valid.'], 401);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($raw, true) ?: [];

        $event = is_string($payload['event'] ?? null) ? $payload['event'] : null;
        $messageId = is_string($payload['message_id'] ?? null) ? $payload['message_id'] : null;
        $occurredAt = is_string($payload['occurred_at'] ?? null) ? $payload['occurred_at'] : null;

        if ($event === null || $messageId === null) {
            return response()->json(['message' => 'Payload tidak lengkap.'], 422);
        }

        // Kunci deduplikasi sesuai anjuran dokumentasi. Kolom external_id
        // hanya memuat 120 karakter, jadi kunci yang kepanjangan diringkas
        // menjadi hash — memangkasnya begitu saja berisiko bertabrakan.
        $externalId = "{$messageId}:{$event}:".($occurredAt ?? '');

        if (mb_strlen($externalId) > 120) {
            $externalId = 'sha256:'.hash('sha256', $externalId);
        }

        if (WebhookEvent::where('provider', 'kirim-email')
            ->where('external_id', $externalId)
            ->where('status', 'processed')
            ->exists()
        ) {
            return response()->json(['message' => 'Sudah diproses.']);
        }

        $this->applyToMessage($messageId, $event, $occurredAt, $payload);

        WebhookEvent::create([
            'provider' => 'kirim-email',
            'event' => $event,
            'external_id' => $externalId,
            'payload' => $payload,
            'ip_address' => $request->ip(),
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        return response()->json(['message' => 'Diterima.']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyToMessage(
        string $messageId,
        string $event,
        ?string $occurredAt,
        array $payload,
    ): void {
        $message = EmailMessage::where('message_id', $messageId)->first();

        if ($message === null) {
            // Email yang tidak kita kenal — misalnya dikirim dari dashboard
            // kirim.id. Peristiwanya tetap tercatat di webhook_events.
            return;
        }

        /*
         * kirim.id mengirim waktunya ber-akhiran Z, dan Carbon::parse
         * mempertahankan zona itu pada objeknya. Eloquent lalu menyimpan
         * objek itu apa adanya — jam UTC masuk ke kolom yang dibaca
         * sebagai WIB, sehingga email yang terkirim pukul 08:02 tercatat
         * 01:02. Dipindahkan ke zona aplikasi lebih dulu.
         */
        $at = $occurredAt === null
            ? now()
            : Carbon::parse($occurredAt)->setTimezone(config('app.timezone'));

        // Pantulan dan laporan spam tidak boleh tertimpa oleh peristiwa
        // "delivered" yang datang terlambat: urutan kedatangan tidak dijamin.
        match ($event) {
            'delivered' => $message->status->needsAttention()
                ? null
                : $message->update(['status' => EmailStatus::Delivered, 'delivered_at' => $at]),
            'bounce' => $message->update([
                'status' => EmailStatus::Bounced,
                'bounced_at' => $at,
                'bounce_reason' => is_string($payload['reason'] ?? null)
                    ? mb_substr($payload['reason'], 0, 250)
                    : null,
            ]),
            'complaint' => $message->update([
                'status' => EmailStatus::Complained,
                'complained_at' => $at,
            ]),
            // Peristiwa lain (open, click, unsubscribe) tidak mengubah status
            // pengiriman dan cukup tersimpan di webhook_events.
            default => null,
        };
    }
}
