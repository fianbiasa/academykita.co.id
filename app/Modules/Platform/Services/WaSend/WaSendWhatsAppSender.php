<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\WaSend;

use App\Modules\Platform\Contracts\WhatsAppSender;
use App\Modules\Platform\Exceptions\WaSendRequestFailed;
use App\Support\NomorWhatsApp;

class WaSendWhatsAppSender implements WhatsAppSender
{
    public function __construct(private readonly WaSendClient $client) {}

    public function isConfigured(): bool
    {
        return $this->client->isEnabled();
    }

    public function send(string $to, string $text): ?string
    {
        $nomor = NomorWhatsApp::baku($to);

        if ($nomor === null) {
            /*
             * 422 dipilih sengaja: itulah kode yang dipakai WaSend untuk
             * nomor tidak sah, dan dengan kode yang sama pemanggilnya
             * memperlakukan kegagalan ini sebagai permanen — nomor yang
             * salah tidak akan menjadi benar karena diulang.
             */
            throw new WaSendRequestFailed("Nomor WhatsApp tidak sah: {$to}", 422);
        }

        $data = $this->client->post(
            "/sessions/{$this->client->session()}/send/text",
            ['to' => $nomor, 'text' => $text],
        );

        return is_string($data['message_id'] ?? null) ? $data['message_id'] : null;
    }

    public function status(): array
    {
        $data = $this->client->get("/sessions/{$this->client->session()}");

        $status = is_string($data['status'] ?? null) ? $data['status'] : 'UNKNOWN';

        /*
         * Hanya WORKING yang berarti siap. STARTING dan SCAN_QR_CODE
         * tampak "hidup" tetapi tidak satu pun pesan akan terkirim
         * darinya — dan tombol uji yang menyatakan hijau untuk keduanya
         * hanya menunda penemuan masalahnya.
         */
        return ['connected' => $status === 'WORKING', 'status' => $status];
    }
}
