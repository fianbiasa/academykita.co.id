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
use App\Modules\Platform\Exceptions\WaSendRequestFailed;
use App\Modules\Platform\Services\Kirim\EmailWebhookRegistrar;
use App\Modules\Platform\Services\Kirim\KirimClient;
use App\Modules\Platform\Services\Kirim\KirimPushNotifier;
use App\Modules\Platform\Services\Kirim\SendingDomainList;
use App\Modules\Platform\Services\WaSend\WaSendClient;
use App\Modules\Platform\Services\WaSend\WaSendWhatsAppSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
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
        'integration.duitku.api_key',
        'integration.qris.api_key',
        'integration.qris.webhook_secret',
        'integration.wasend.api_key',
        'integration.turnstile.secret_key',
    ];

    /*
     * Secret webhook email tidak ikut di sini: nilainya datang dari kirim.id
     * saat pendaftaran, bukan diketik Owner. Lihat registerWebhook().
     */

    /**
     * @var list<string>
     */
    private const PLAIN_FIELDS = [
        'integration.kirim.sending_domain_id',
        'integration.kirim.from_email',
        'integration.kirim.from_name',
        'integration.kirim.reply_to',
        'integration.kirim.notif_site',
        'integration.kirim.tracking_key',
        'integration.kirim.tracking_domain',
        'integration.duitku.merchant_code',
        'integration.duitku.sandbox',
        'integration.qris.base_url',
        'integration.wasend.session',
        'integration.wasend.enabled',
        'integration.turnstile.site_key',
        'integration.turnstile.enabled',
    ];

    /**
     * Saklar tiap cara pembayaran, dibaca bersama PLAIN_FIELDS tetapi
     * DITULIS tersendiri.
     *
     * Terpisah karena artinya saat tidak dikirim berbeda. Kolom biasa
     * yang absen boleh ditulis kosong; saklar pembayaran yang absen
     * berarti "jangan diubah". Ikut PLAIN_FIELDS, sebuah permintaan yang
     * hanya membawa kolom kirim.id — seperti yang dilakukan sebagian
     * formulir dan tes — akan mematikan SELURUH cara pembayaran
     * sekaligus, dan tidak ada seorang pun yang dapat menyelesaikan
     * pendaftarannya sampai ada yang menyadari sebabnya.
     *
     * @var list<string>
     */
    private const PAYMENT_METHOD_FIELDS = [
        'integration.manual.enabled',
        'integration.duitku.enabled',
        'integration.qris.enabled',
    ];

    /**
     * @return list<string>
     */
    private function asArray(mixed $nilai): array
    {
        if (is_string($nilai)) {
            $nilai = json_decode($nilai, true);
        }

        return is_array($nilai)
            ? array_values(array_filter($nilai, fn (mixed $k): bool => is_string($k) && $k !== ''))
            : [];
    }

    public function __construct(
        private readonly SettingStore $settings,
        private readonly KirimClient $client,
        private readonly EmailWebhookRegistrar $webhooks,
        private readonly SendingDomainList $sendingDomains,
    ) {}

    public function index(): Response
    {
        return inertia('admin/integrations/index', [
            'settings' => collect([...self::PLAIN_FIELDS, ...self::PAYMENT_METHOD_FIELDS])
                ->mapWithKeys(fn (string $key): array => [$key => $this->asString($this->settings->get($key, ''))])
                ->all(),
            'secrets' => collect(self::SECRET_FIELDS)
                ->mapWithKeys(fn (string $key): array => [$key => $this->settings->hasSecret($key)])
                ->all(),
            'webhookUrl' => route('webhook.kirim.notif'),
            'emailWebhookUrl' => route('webhook.kirim.email'),
            'duitkuCallbackUrl' => route('webhook.duitku'),
            'qrisCallbackUrl' => route('webhook.qris'),
            /*
             * Kanal mana saja yang ditawarkan. Daftar yang TERSEDIA
             * dibaca terpisah lewat admin.duitku.channels — memanggil
             * Duitku dari sini berarti modul Platform bergantung pada
             * Billing, dan batas itu dijaga ModuleBoundaryTest.
             */
            'duitkuChannels' => $this->asArray(
                $this->settings->get('integration.duitku.channels', []),
            ),
            // Snippet notifikasi tidak berguna tanpa service worker di akar
            // situs, dan berkas itu harus diunduh dari dasbor kirim.id —
            // isinya tidak didokumentasikan, jadi tidak boleh dikarang.
            'pushServiceWorkerInstalled' => file_exists(public_path(KirimPushNotifier::SERVICE_WORKER)),
            'pushServiceWorkerUrl' => url('/'.KirimPushNotifier::SERVICE_WORKER),
            /*
             * Ditunda agar halaman tetap terbuka seketika. Daftar domain
             * menuntut satu permintaan ke kirim.id, dan layanan luar yang
             * sedang lambat tidak boleh menahan halaman tempat Owner
             * memperbaiki integrasinya.
             */
            'sendingDomains' => Inertia::defer(fn (): array => $this->sendingDomains->all(), rescue: true),
            'emailWebhookRegistered' => $this->webhooks->isRegistered(),
            'docsUrl' => 'https://panduan.kirim.id/',
        ]);
    }

    /**
     * Pengaturan bertipe boolean kembali sebagai bool dari penyimpanan,
     * sementara formulirnya bekerja dengan nilai "1" dan "0". Tanpa
     * penyeragaman ini, pilihan mode Duitku selalu tampil kosong.
     */
    private function asString(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return is_scalar($value) ? (string) $value : '';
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
            // Kode situs kini ikut dirender ke atribut HTML. Blade yang
            // menjadi pertahanan sebenarnya; pola ini menolak Owner yang
            // tidak sengaja menempel seluruh tag <script>.
            'integration.kirim.notif_site' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._:-]{3,64}$/'],
            'integration.kirim.tracking_key' => ['nullable', 'string', 'regex:/^kt_[A-Za-z0-9_-]{4,64}$/'],
            'integration.kirim.tracking_domain' => ['nullable', 'string', 'regex:/^\\.?[A-Za-z0-9][A-Za-z0-9.-]{1,98}[A-Za-z0-9]$/'],
            'integration.duitku.api_key' => ['nullable', 'string', 'max:100'],
            'integration.duitku.merchant_code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{3,20}$/'],
            'integration.duitku.sandbox' => ['nullable', 'in:0,1'],
            /*
             * Kunci API dan webhook secret QRIS adalah teks buram tanpa
             * awalan yang didokumentasikan, jadi yang bisa diperiksa
             * hanyalah panjangnya. Keduanya berbeda peran dan TIDAK
             * boleh tertukar: kunci API memanggil gateway, webhook
             * secret hanya memverifikasi webhook yang masuk.
             */
            'integration.qris.api_key' => ['nullable', 'string', 'max:255'],
            'integration.qris.webhook_secret' => ['nullable', 'string', 'max:255'],
            /*
             * http ikut diterima agar gateway yang dipasang sendiri
             * dapat diuji dari lingkungan lokal. Produksi tetap https —
             * kunci API ikut di setiap permintaan.
             */
            'integration.qris.base_url' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'integration.manual.enabled' => ['nullable', 'in:0,1'],
            'integration.duitku.enabled' => ['nullable', 'in:0,1'],
            'integration.qris.enabled' => ['nullable', 'in:0,1'],
            'integration.duitku.channels' => ['nullable', 'array'],
            'integration.duitku.channels.*' => ['string', 'max:10'],
            /*
             * Kunci WaSend berawalan `ws_` menurut dokumentasinya. Polanya
             * dijaga di sini supaya Owner yang tidak sengaja menempel
             * seluruh baris contoh — atau kunci layanan lain — tahu
             * kesalahannya sebelum pesan pertama gagal terkirim.
             */
            'integration.wasend.api_key' => ['nullable', 'string', 'regex:/^ws_[A-Za-z0-9]{8,96}$/'],
            /*
             * Kunci Turnstile berawalan angka lalu huruf x. Kunci asli
             * memakai 0x; kunci uji resmi Cloudflare memakai 1x, 2x, dan
             * 3x — pola di bawah sengaja menerima keduanya, karena
             * memaksa 0x berarti staging tidak dapat diuji sama sekali
             * dan penyaringnya justru dimatikan agar tidak mengganggu.
             *
             * Pemeriksaan ini menangkap salah tempel: nilai acak atau
             * kunci yang tertukar posisinya kalau lolos hanya tampak
             * sebagai "verifikasi gagal" pada setiap pengunjung, tanpa
             * satu pun petunjuk sebabnya.
             */
            'integration.turnstile.site_key' => ['nullable', 'string', 'max:120', 'regex:/^[0-9]x[A-Za-z0-9_-]{10,}$/'],
            'integration.turnstile.secret_key' => ['nullable', 'string', 'max:120', 'regex:/^[0-9]x[A-Za-z0-9_-]{10,}$/'],
            'integration.wasend.session' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,40}$/'],
            'integration.wasend.enabled' => ['nullable', 'in:0,1'],
        ], [
            'integration.kirim.api_key.regex' => 'Kunci API harus berformat api_kirim diikuti 32 huruf atau angka.',
            'integration.kirim.tracking_key.regex' => 'Kode pelacakan harus berformat kt_ diikuti huruf atau angka. Salin dari kirim.id → Pengaturan → Pelacakan Konversi.',
            'integration.kirim.tracking_domain.regex' => 'Domain pelacakan hanya boleh berisi nama domain, misalnya .academykita.co.id.',
            'integration.duitku.merchant_code.regex' => 'Kode merchant Duitku hanya berisi huruf dan angka, 3 sampai 20 karakter.',
            'integration.qris.base_url.url' => 'Alamat API QRIS harus berupa URL lengkap, misalnya https://qris.academykita.co.id/api/v1.',
            'integration.kirim.notif_site.regex' => 'Isi kode situsnya saja, bukan seluruh tag <script>. Salin dari kirim.id → Notifikasi → Situs.',
            'integration.wasend.api_key.regex' => 'Kunci API WaSend berformat ws_ diikuti huruf atau angka. Salin dari wasend.web.id → API Keys.',
            'integration.wasend.session.regex' => 'Nama session hanya boleh huruf, angka, garis bawah, dan tanda hubung. Salin dari wasend.web.id → Sessions.',
        ], [
            'integration.kirim.api_key' => 'kunci API',
            'integration.kirim.sending_domain_id' => 'ID domain pengirim',
            'integration.kirim.from_email' => 'email pengirim',
            'integration.kirim.reply_to' => 'email balasan',
            'integration.kirim.notif_site' => 'kode situs notifikasi',
            'integration.kirim.tracking_key' => 'kode pelacakan konversi',
            'integration.kirim.tracking_domain' => 'domain pelacakan',
            'integration.duitku.merchant_code' => 'kode merchant Duitku',
            'integration.duitku.sandbox' => 'mode Duitku',
            'integration.qris.api_key' => 'kunci API QRIS',
            'integration.qris.webhook_secret' => 'webhook secret QRIS',
            'integration.qris.base_url' => 'alamat API QRIS',
        ]);

        /*
         * Saklar pembayaran: yang TIDAK dikirim berarti tidak diubah.
         *
         * Keadaan sesudah penyimpanan dihitung lebih dulu, lalu dijaga
         * agar paling tidak satu cara pembayaran tetap menyala.
         * Mematikan semuanya membuat setiap pendaftaran berakhir pada
         * halaman tanpa satu pun tombol bayar — dan Owner harus melihat
         * sebabnya di sini, bukan nanti lewat laporan peserta yang tidak
         * bisa menyelesaikan pendaftarannya.
         */
        $saklar = [];

        foreach (self::PAYMENT_METHOD_FIELDS as $key) {
            $dikirim = data_get($validated, $key);

            $saklar[$key] = $dikirim === null
                ? (bool) $this->settings->get($key, true)
                : $dikirim === '1';
        }

        if (! in_array(true, $saklar, true)) {
            return back()->withErrors([
                'integration.manual.enabled' => 'Setidaknya satu cara pembayaran harus tetap aktif.',
            ]);
        }

        foreach ($saklar as $key => $aktif) {
            $this->settings->set($key, $aktif ? '1' : '0');
        }

        foreach (self::PLAIN_FIELDS as $key) {
            $this->settings->set($key, data_get($validated, $key) ?? '');
        }

        /*
         * Disimpan terpisah karena bentuknya daftar, bukan teks. Tidak
         * boleh ikut PLAIN_FIELDS yang memaksa setiap nilai menjadi
         * string — daftar kanal yang berubah menjadi "Array" membuat
         * seluruh pilihan admin hilang tanpa satu pun pesan galat.
         */
        $this->settings->set(
            'integration.duitku.channels',
            array_values(data_get($validated, 'integration.duitku.channels') ?? []),
        );

        foreach (self::SECRET_FIELDS as $key) {
            $value = data_get($validated, $key);

            // Kolom rahasia yang dibiarkan kosong berarti tidak diubah.
            // Tanpa aturan ini, menyimpan perubahan kecil akan menghapus
            // kunci API yang sudah terpasang.
            if ($value !== null && $value !== '') {
                /*
                 * setSecret, bukan set. set() hanya mengenkripsi bila
                 * barisnya sudah bertanda rahasia, dan baris yang baru
                 * pertama kali disimpan belum — sehingga kunci API
                 * integrasi baru tersimpan polos tanpa satu pun gejala.
                 */
                $this->settings->setSecret($key, $value);
            }
        }

        return back()->with('success', 'Pengaturan integrasi disimpan.');
    }

    /**
     * Mendaftarkan webhook email di kirim.id dan menyimpan secret-nya.
     *
     * kirim.id hanya menampilkan secret satu kali, sehingga pendaftarannya
     * dilakukan dari sini agar nilainya langsung tersimpan.
     */
    public function registerWebhook(): RedirectResponse
    {
        if (! $this->client->isConfigured()) {
            return back()->withErrors(['webhook' => 'Kunci API belum diisi.']);
        }

        $url = route('webhook.kirim.email');

        if (! str_starts_with($url, 'https://')) {
            return back()->withErrors([
                'webhook' => "kirim.id hanya menerima URL https. URL saat ini: {$url}.",
            ]);
        }

        try {
            $this->webhooks->register($url);
        } catch (KirimRequestFailed $exception) {
            return back()->withErrors([
                'webhook' => "Pendaftaran gagal ({$exception->statusCode}): {$exception->getMessage()}",
            ]);
        }

        return back()->with('success', 'Webhook email terdaftar. Status pengiriman kini terpantau otomatis.');
    }

    public function unregisterWebhook(): RedirectResponse
    {
        try {
            $this->webhooks->unregister();
        } catch (KirimRequestFailed $exception) {
            return back()->withErrors([
                'webhook' => "Penghapusan gagal ({$exception->statusCode}): {$exception->getMessage()}",
            ]);
        }

        return back()->with('success', 'Webhook email dihapus.');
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

    /**
     * Uji sambungan WhatsApp.
     *
     * Memeriksa keadaan session, bukan mengirim pesan percobaan. Pesan
     * percobaan menghabiskan kuota harian dan masuk ke WhatsApp orang
     * sungguhan; keadaan session sudah menjawab pertanyaan yang
     * sebenarnya — apakah nomornya tersambung dan siap mengirim.
     */
    public function testWhatsApp(WaSendClient $wasend): RedirectResponse
    {
        if (! $wasend->isConfigured()) {
            return back()->withErrors([
                'wasend' => 'Kunci API dan nama session WaSend belum diisi.',
            ]);
        }

        /*
         * Dibuat langsung, bukan diambil dari container. Yang terdaftar
         * di sana berubah menjadi NullWhatsAppSender ketika saklarnya
         * masih mati — padahal justru saat itulah Owner menguji
         * koneksinya, sebelum berani menyalakannya.
         */
        try {
            $keadaan = (new WaSendWhatsAppSender($wasend))->status();
        } catch (WaSendRequestFailed $exception) {
            return back()->withErrors([
                'wasend' => "Koneksi gagal ({$exception->statusCode}): {$exception->getMessage()}",
            ]);
        }

        if (! $keadaan['connected']) {
            return back()->withErrors([
                'wasend' => "Session berstatus {$keadaan['status']}, belum siap mengirim. "
                    .'Buka wasend.web.id dan pindai ulang QR-nya sampai berstatus WORKING.',
            ]);
        }

        return back()->with('success', 'Session WhatsApp tersambung dan siap mengirim.');
    }
}
