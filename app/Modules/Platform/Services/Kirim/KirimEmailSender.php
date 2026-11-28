<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\EmailSender;
use App\Modules\Platform\Contracts\SettingStore;

/**
 * Pengiriman email lewat POST /v1/messages.
 *
 * Sumber: https://panduan.kirim.id/email/developer/kirim-email
 *   Wajib: to, subject, html, sending_domain_id
 *   Opsional: from_email, from_name, reply_to, type, text, metadata, attachments
 *   Sukses 201 dengan {"message_id": "...", "status": "queued"}
 *   Header Idempotency-Key (8–100 karakter) mencegah kiriman ganda
 */
class KirimEmailSender implements EmailSender
{
    public function __construct(
        private readonly KirimClient $client,
        private readonly SettingStore $settings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->client->isConfigured() && $this->sendingDomainId() !== null;
    }

    public function send(
        string $to,
        string $subject,
        string $html,
        ?string $idempotencyKey = null,
        array $metadata = [],
        array $attachments = [],
    ): ?string {
        $payload = array_filter([
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
            'sending_domain_id' => $this->sendingDomainId(),
            'from_email' => $this->setting('integration.kirim.from_email'),
            'from_name' => $this->setting('integration.kirim.from_name'),
            'reply_to' => $this->setting('integration.kirim.reply_to'),
            // Email operasional selalu transaksional: tanpa pelacakan buka,
            // tanpa footer berhenti berlangganan, dan tetap terkirim ke
            // peserta yang sudah berhenti berlangganan pemasaran.
            'type' => 'transactional',
            'metadata' => $metadata === [] ? null : $metadata,
            'attachments' => $attachments === [] ? null : $attachments,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        $headers = [];

        if ($idempotencyKey !== null) {
            // Kunci dipotong sesuai batas dokumentasi: 8–100 karakter.
            $headers['Idempotency-Key'] = substr($idempotencyKey, 0, 100);
        }

        $response = $this->client->post('/messages', $payload, $headers);

        return is_string($response['message_id'] ?? null) ? $response['message_id'] : null;
    }

    private function sendingDomainId(): ?int
    {
        $value = $this->settings->get('integration.kirim.sending_domain_id');

        return is_numeric($value) ? (int) $value : null;
    }

    private function setting(string $key): ?string
    {
        $value = $this->settings->get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
