<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile — penyaring bot untuk formulir publik.
 *
 * Dipasang pada formulir yang penyalahgunaannya berbiaya nyata: pesan
 * masuk, pengajuan korporat, pendaftaran akun, dan pengiriman kode
 * WhatsApp. Yang terakhir paling mahal — satu penekanan tombol berarti
 * satu pesan berbayar terkirim.
 *
 * Kuncinya disimpan sebagai pengaturan, bukan variabel lingkungan,
 * mengikuti integrasi lain di aplikasi ini: Owner dapat memasang,
 * mengganti, dan mematikannya sendiri tanpa deploy. Secret key ditandai
 * rahasia sehingga tidak pernah dikirim kembali ke halaman pengaturan.
 */
class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(private readonly SettingStore $settings) {}

    /**
     * Turnstile hanya berjalan bila dinyalakan DAN kedua kuncinya terisi.
     *
     * Tanpa syarat kedua, menyalakan sakelarnya sebelum kuncinya dipasang
     * akan menolak setiap pengiriman formulir publik — seluruh jalur
     * kontak, pendaftaran, dan kode masuk mati sekaligus, dan pesan
     * galatnya hanya berkata verifikasi gagal.
     */
    public function enabled(): bool
    {
        return (bool) $this->settings->get('integration.turnstile.enabled')
            && $this->siteKey() !== ''
            && $this->secretKey() !== '';
    }

    public function siteKey(): string
    {
        return trim((string) $this->settings->get('integration.turnstile.site_key'));
    }

    private function secretKey(): string
    {
        return trim((string) $this->settings->get('integration.turnstile.secret_key'));
    }

    /**
     * Memeriksa token ke Cloudflare.
     *
     * Mengembalikan true ketika Turnstile tidak aktif: pemanggilnya tidak
     * perlu memeriksa dua hal, dan aplikasi tetap berjalan apa adanya
     * selama kuncinya belum dipasang.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if ($token === null || trim($token) === '') {
            return false;
        }

        try {
            $jawaban = Http::asForm()
                ->timeout(10)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => $this->secretKey(),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (\Throwable $e) {
            /*
             * Cloudflare tidak terjangkau — jaringan putus, DNS gagal,
             * atau waktunya habis. Permintaannya DITOLAK, bukan
             * diloloskan: memilih lolos saat pemeriksaan mati membuat
             * penyaring ini dapat dilumpuhkan siapa pun yang mampu
             * mengganggu satu panggilan keluar.
             */
            Log::warning('Turnstile tidak dapat dihubungi.', ['pesan' => $e->getMessage()]);

            return false;
        }

        if ($jawaban->failed()) {
            Log::warning('Turnstile membalas galat.', ['status' => $jawaban->status()]);

            return false;
        }

        return (bool) $jawaban->json('success', false);
    }
}
