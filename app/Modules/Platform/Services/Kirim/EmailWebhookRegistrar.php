<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use App\Modules\Platform\Http\Controllers\Webhook\KirimEmailWebhookController;

/**
 * Pendaftaran webhook email di kirim.id.
 *
 * Sumber: https://panduan.kirim.id/email/developer/webhook
 *   POST   /v1/webhooks  {url, event_types}  → 201, memuat `secret`
 *   GET    /v1/webhooks
 *   DELETE /v1/webhooks/{id}                 → {"deleted": true}
 *   Maksimal 10 webhook per akun; URL wajib https.
 *
 * Secret hanya ditampilkan sekali saat pendaftaran, sehingga disimpan di
 * sini juga — menyuruh Owner menyalinnya manual berarti satu kesempatan
 * saja untuk salah tempel, tanpa cara memulihkannya selain mendaftar ulang.
 */
class EmailWebhookRegistrar
{
    public const ID_SETTING = 'integration.kirim.email_webhook_id';

    /**
     * Email transaksional dikirim tanpa pelacakan, sehingga `open` dan
     * `click` tidak akan pernah terkirim. Berlangganan ketiganya saja
     * menjaga lalu lintas webhook tetap sesuai yang bisa kita olah.
     *
     * @var list<string>
     */
    public const EVENT_TYPES = ['delivered', 'bounce', 'complaint'];

    public function __construct(
        private readonly KirimClient $client,
        private readonly SettingStore $settings,
    ) {}

    public function isRegistered(): bool
    {
        return $this->settings->hasSecret(KirimEmailWebhookController::SECRET_SETTING)
            && $this->webhookId() !== null;
    }

    public function webhookId(): ?string
    {
        $id = $this->settings->get(self::ID_SETTING);

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * Mendaftarkan webhook dan menyimpan secret-nya.
     *
     * Pendaftaran lama dihapus lebih dulu. Tanpa itu, mendaftar ulang —
     * satu-satunya cara memulihkan rahasia yang basi — meninggalkan dua
     * webhook pada URL yang sama: yang baru terverifikasi, yang lama
     * ditolak selamanya. Peristiwanya memang tersaring deduplikasi,
     * tetapi penolakannya tidak pernah berhenti, padahal justru
     * peringatan itulah yang seharusnya menandai kerusakan sungguhan.
     *
     * @throws KirimRequestFailed
     */
    public function register(string $url): void
    {
        if ($this->webhookId() !== null) {
            $this->unregister();
        }

        $response = $this->client->post('/webhooks', [
            'url' => $url,
            'event_types' => self::EVENT_TYPES,
        ]);

        $secret = data_get($response, 'secret') ?? data_get($response, 'data.secret');
        $id = data_get($response, 'id') ?? data_get($response, 'data.id');

        if (! is_string($secret) || $secret === '') {
            throw new KirimRequestFailed(
                'kirim.id tidak mengembalikan secret webhook. Periksa daftar webhook di dashboard sebelum mendaftar ulang.',
                422,
            );
        }

        $this->settings->set(KirimEmailWebhookController::SECRET_SETTING, $secret);
        $this->settings->set(self::ID_SETTING, (string) $id);
    }

    /**
     * @throws KirimRequestFailed
     */
    public function unregister(): void
    {
        $id = $this->webhookId();

        if ($id !== null) {
            $this->client->delete("/webhooks/{$id}");
        }

        $this->settings->set(KirimEmailWebhookController::SECRET_SETTING, '');
        $this->settings->set(self::ID_SETTING, '');
    }
}
