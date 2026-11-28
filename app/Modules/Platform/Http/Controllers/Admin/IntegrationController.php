<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use App\Modules\Platform\Services\Kirim\KirimClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Pengaturan integrasi kirim.id. Khusus Owner.
 *
 * Nilai rahasia tidak pernah dikirim kembali ke klien — halaman hanya
 * memberi tahu apakah sebuah rahasia sudah terisi. Mengosongkan kolomnya
 * berarti "biarkan apa adanya", bukan "hapus".
 */
class IntegrationController
{
    /**
     * @var list<string>
     */
    private const SECRET_FIELDS = [
        'integration.kirim.api_key',
        'integration.kirim.notif_webhook_secret',
    ];

    /**
     * @var list<string>
     */
    private const PLAIN_FIELDS = [
        'integration.kirim.sending_domain_id',
        'integration.kirim.from_email',
        'integration.kirim.from_name',
        'integration.kirim.reply_to',
        'integration.kirim.notif_site',
    ];

    public function __construct(
        private readonly SettingStore $settings,
        private readonly KirimClient $client,
    ) {}

    public function index(): Response
    {
        return inertia('admin/integrations/index', [
            'settings' => collect(self::PLAIN_FIELDS)
                ->mapWithKeys(fn (string $key): array => [$key => $this->settings->get($key, '')])
                ->all(),
            'secrets' => collect(self::SECRET_FIELDS)
                ->mapWithKeys(fn (string $key): array => [$key => $this->settings->hasSecret($key)])
                ->all(),
            'webhookUrl' => route('webhook.kirim.notif'),
            'docsUrl' => 'https://panduan.kirim.id/',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'integration.kirim.api_key' => ['nullable', 'string', 'regex:/^api_kirim[A-Za-z0-9]{32}$/'],
            'integration.kirim.notif_webhook_secret' => ['nullable', 'string', 'max:255'],
            'integration.kirim.sending_domain_id' => ['nullable', 'integer', 'min:1'],
            'integration.kirim.from_email' => ['nullable', 'email:rfc', 'max:180'],
            'integration.kirim.from_name' => ['nullable', 'string', 'max:100'],
            'integration.kirim.reply_to' => ['nullable', 'email:rfc', 'max:180'],
            'integration.kirim.notif_site' => ['nullable', 'string', 'max:64'],
        ], [
            'integration.kirim.api_key.regex' => 'Kunci API harus berformat api_kirim diikuti 32 huruf atau angka.',
        ], [
            'integration.kirim.api_key' => 'kunci API',
            'integration.kirim.sending_domain_id' => 'ID domain pengirim',
            'integration.kirim.from_email' => 'email pengirim',
            'integration.kirim.reply_to' => 'email balasan',
            'integration.kirim.notif_site' => 'kode situs notifikasi',
        ]);

        foreach (self::PLAIN_FIELDS as $key) {
            $this->settings->set($key, data_get($validated, $key) ?? '');
        }

        foreach (self::SECRET_FIELDS as $key) {
            $value = data_get($validated, $key);

            // Kolom rahasia yang dibiarkan kosong berarti tidak diubah.
            // Tanpa aturan ini, menyimpan perubahan kecil akan menghapus
            // kunci API yang sudah terpasang.
            if ($value !== null && $value !== '') {
                $this->settings->set($key, $value);
            }
        }

        return back()->with('success', 'Pengaturan integrasi disimpan.');
    }

    /**
     * Menguji koneksi lewat GET /v1/account. Tidak memotong koin.
     */
    public function test(): RedirectResponse
    {
        if (! $this->client->isConfigured()) {
            return back()->withErrors(['test' => 'Kunci API belum diisi.']);
        }

        try {
            $account = $this->client->account();
        } catch (KirimRequestFailed $exception) {
            return back()->withErrors([
                'test' => "Koneksi gagal ({$exception->statusCode}): {$exception->getMessage()}",
            ]);
        }

        $coins = data_get($account, 'email.coins');

        return back()->with(
            'success',
            'Koneksi ke kirim.id berhasil.'
                .($coins === null ? '' : " Sisa koin email: {$coins}."),
        );
    }
}
