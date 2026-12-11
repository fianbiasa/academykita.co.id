<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateClick;
use App\Support\AlamatSitus;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Mencatat satu pembukaan halaman lewat tautan rujukan.
 *
 * Yang dicatat sengaja sedikit: halaman tujuan, asal kedatangan yang
 * sudah disederhanakan, jenis perangkat, dan sidik jari pengunjung
 * berupa hash harian. Alamat IP dan user agent TIDAK disimpan apa adanya
 * — keduanya data pribadi, dan untuk menghitung pengunjung unik hari itu
 * hash sudah cukup.
 */
class ClickRecorder
{
    /**
     * Asal kedatangan yang dikenali, dipetakan dari nama host perujuk.
     *
     * Disederhanakan menjadi nama yang terbaca afiliat. Alamat perujuk
     * penuh tidak disimpan: di dalamnya kerap ada parameter pencarian
     * dan pengenal sesi milik situs lain.
     *
     * @var array<string, string>
     */
    private const SOURCES = [
        'wa.me' => 'whatsapp',
        'whatsapp.com' => 'whatsapp',
        'l.instagram.com' => 'instagram',
        'instagram.com' => 'instagram',
        'facebook.com' => 'facebook',
        'l.facebook.com' => 'facebook',
        'm.facebook.com' => 'facebook',
        'web.telegram.org' => 'telegram',
        't.me' => 'telegram',
        'tiktok.com' => 'tiktok',
        'linkedin.com' => 'linkedin',
        'youtube.com' => 'youtube',
        'google.com' => 'google',
        'google.co.id' => 'google',
        'bing.com' => 'bing',
        'mail.google.com' => 'email',
        'outlook.com' => 'email',
    ];

    /**
     * Kunjungan berulang dari pengunjung yang sama dalam rentang ini
     * dianggap satu klik.
     *
     * Memuat ulang halaman bukan klik baru. Tanpa jeda ini, afiliat yang
     * memeriksa tautannya sendiri beberapa kali sudah membuat angkanya
     * salah — dan pengunjung yang membolak-balik halaman membuatnya jauh
     * lebih salah lagi.
     */
    private const JEDA_MENIT = 30;

    public function record(Affiliate $affiliate, Request $request, string $visitorId): ?AffiliateClick
    {
        /*
         * Perayap tidak dihitung. Tanpa penyaring ini, kunjungan robot
         * membengkakkan jumlah klik dan membuat tingkat konversi tampak
         * jauh lebih buruk daripada kenyataannya — afiliat lalu mengira
         * tautannya tidak bekerja.
         */
        if ($this->looksLikeBot($request->userAgent())) {
            return null;
        }

        $hash = $this->visitorHash($visitorId);

        if ($this->baruSajaDicatat($affiliate, $hash)) {
            return null;
        }

        return AffiliateClick::create([
            'affiliate_id' => $affiliate->id,
            'landing_path' => mb_substr(trim($request->path(), '/'), 0, 255),
            'source' => $this->sourceOf($request->headers->get('referer')),
            'device' => $this->deviceOf($request->userAgent()),
            'visitor_hash' => $hash,
        ]);
    }

    private function baruSajaDicatat(Affiliate $affiliate, string $hash): bool
    {
        return AffiliateClick::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('visitor_hash', $hash)
            ->where('created_at', '>=', now()->subMinutes(self::JEDA_MENIT))
            ->exists();
    }

    /**
     * Sidik jari pengunjung, dari penanda acak di peramban.
     *
     * Bukan lagi turunan alamat IP. Produksi berjalan di balik proxy
     * hosting bersama, dan tanpa konfigurasi trusted proxy seluruh
     * pengunjung berbagi SATU alamat IP — dua orang berbeda dengan
     * peramban yang sama akan terhitung sebagai satu pengunjung unik,
     * dan angkanya tidak pernah benar.
     *
     * Penanda acak di cookie pihak pertama justru lebih sedikit
     * menyimpan data pribadi daripada hash IP: ia tidak diturunkan dari
     * apa pun milik orangnya. Yang disimpan di basis data pun hash-nya,
     * bukan penandanya sendiri, sehingga baris klik tidak dapat
     * dicocokkan balik ke cookie siapa pun.
     */
    private function visitorHash(string $visitorId): string
    {
        return hash('sha256', $visitorId.'|'.config('app.key'));
    }

    private function sourceOf(?string $referer): string
    {
        if ($referer === null || $referer === '') {
            return 'langsung';
        }

        $host = Str::lower((string) parse_url($referer, PHP_URL_HOST));

        /*
         * Dibandingkan pada domain terdaftarnya, bukan host penyajinya.
         * Apex dan `www.` adalah situs yang sama bagi kita — rujukan
         * dari salah satunya tetap 'langsung', berapa kali pun host
         * kanonis di APP_URL berpindah di antara keduanya.
         */
        if ($host === '' || Str::replaceFirst('www.', '', $host) === AlamatSitus::domain()) {
            return 'langsung';
        }

        foreach (self::SOURCES as $pola => $nama) {
            if (str_ends_with($host, $pola)) {
                return $nama;
            }
        }

        // Host yang tidak dikenal tetap berguna: afiliat dapat melihat
        // situs mana yang memuat tautannya.
        return mb_substr(Str::replaceFirst('www.', '', $host), 0, 60);
    }

    private function deviceOf(?string $agent): string
    {
        $agent = Str::lower($agent ?? '');

        return match (true) {
            str_contains($agent, 'ipad') || str_contains($agent, 'tablet') => 'tablet',
            str_contains($agent, 'mobile') || str_contains($agent, 'android') || str_contains($agent, 'iphone') => 'ponsel',
            $agent === '' => 'lainnya',
            default => 'desktop',
        };
    }

    private function looksLikeBot(?string $agent): bool
    {
        $agent = Str::lower($agent ?? '');

        if ($agent === '') {
            return true;
        }

        foreach (['bot', 'crawler', 'spider', 'slurp', 'preview', 'facebookexternalhit', 'curl', 'wget', 'headless'] as $tanda) {
            if (str_contains($agent, $tanda)) {
                return true;
            }
        }

        return false;
    }
}
