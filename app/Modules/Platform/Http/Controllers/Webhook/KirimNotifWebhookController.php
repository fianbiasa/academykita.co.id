<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Webhook;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Callback notifikasi dorong dari kirim.id.
 *
 * Sumber: https://panduan.kirim.id/notif/developer/webhook-notifikasi
 *   Header  : X-Kirim-Event, X-Kirim-Signature
 *   Tanda tangan: HMAC-SHA256 atas body mentah dengan secret webhook
 *   Peristiwa  : push.subscribed, push.clicked
 *   Amplop     : id, event, sent_at, data
 *   Percobaan ulang memakai `id` yang sama — dipakai untuk deduplikasi.
 *
 * Endpoint ini terbuka ke internet, jadi lapisan pertahanannya:
 * verifikasi tanda tangan, deduplikasi berdasarkan id, dan pencatatan
 * seluruh payload apa pun hasilnya.
 */
class KirimNotifWebhookController
{
    public const SECRET_SETTING = 'integration.kirim.notif_webhook_secret';

    public function __construct(private readonly SettingStore $settings) {}

    public function __invoke(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $signature = (string) $request->header('X-Kirim-Signature', '');
        $event = (string) $request->header('X-Kirim-Event', '');
        $secret = $this->settings->get(self::SECRET_SETTING);

        if (! is_string($secret) || $secret === '') {
            Log::warning('Webhook kirim.id ditolak: secret belum dikonfigurasi.');

            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 503);
        }

        $expected = hash_hmac('sha256', $raw, $secret);

        if (! hash_equals($expected, $signature)) {
            WebhookEvent::create([
                'provider' => 'kirim',
                'event' => $event,
                'external_id' => null,
                'payload' => ['raw_length' => strlen($raw)],
                'ip_address' => $request->ip(),
                'status' => 'rejected_invalid',
            ]);

            return response()->json(['message' => 'Tanda tangan tidak valid.'], 401);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($raw, true) ?: [];
        $externalId = is_scalar($payload['id'] ?? null) ? (string) $payload['id'] : null;

        if ($externalId !== null && WebhookEvent::where('provider', 'kirim')
            ->where('external_id', $externalId)
            ->where('status', 'processed')
            ->exists()
        ) {
            // Percobaan ulang atas peristiwa yang sudah diproses. Dijawab 200
            // agar kirim.id berhenti mengulang.
            return response()->json(['message' => 'Sudah diproses.']);
        }

        WebhookEvent::create([
            'provider' => 'kirim',
            'event' => is_string($payload['event'] ?? null) ? $payload['event'] : $event,
            'external_id' => $externalId,
            'payload' => $payload,
            'ip_address' => $request->ip(),
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        return response()->json(['message' => 'Diterima.']);
    }
}
