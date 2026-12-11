<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Http\Middleware\CaptureReferral;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateClick;
use App\Modules\Affiliate\Models\AffiliateReferral;
use App\Modules\Affiliate\Services\AffiliateStatistics;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pencatatan klik dan angka statistik afiliat.
 *
 * ReferralAttributionTest menjaga cookie dan penetapan rujukan; yang
 * belum dijaga adalah klik yang dicatat di sepanjang jalan itu.
 *
 * Dua hal dijaga paling ketat di sini. Pertama, klik dicatat tanpa
 * menyimpan alamat IP maupun user agent apa adanya — keduanya data
 * pribadi. Kedua, tingkat konversi dihitung terhadap PENGUNJUNG UNIK,
 * bukan total klik: satu orang yang membuka tautan lima kali lalu
 * mendaftar sekali adalah konversi 100%, dan afiliat yang membaca 20%
 * akan mengira tautannya buruk.
 */
class AffiliateStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private const PERAMBAN = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * Penanda pengunjung yang dibawa sepanjang satu tes, meniru satu
     * peramban yang sama. Tanpa ini, setiap permintaan uji tampak datang
     * dari orang baru — dan penjeda kunjungan berulang tidak pernah
     * tersentuh.
     */
    private string $penanda = '';

    /**
     * @param  array<string, string>  $headers
     */
    private function klik(Affiliate $affiliate, string $path = '/', array $headers = []): void
    {
        if ($this->penanda === '') {
            $this->penanda = Str::random(32);
        }

        $this->withUnencryptedCookie(CaptureReferral::VISITOR_COOKIE, $this->penanda)
            ->withHeaders(array_merge(['User-Agent' => self::PERAMBAN], $headers))
            ->get($path.'?ref='.$affiliate->code);
    }

    /**
     * Pengunjung yang belum pernah datang: tanpa cookie penanda sama
     * sekali, sehingga middleware menerbitkan penanda baru untuknya.
     */
    private function klikPengunjungBaru(Affiliate $affiliate): void
    {
        $this->withUnencryptedCookie(CaptureReferral::VISITOR_COOKIE, Str::random(32))
            ->withHeaders(['User-Agent' => self::PERAMBAN])
            ->get('/?ref='.$affiliate->code);
    }

    // --- Pencatatan -----------------------------------------------------

    #[Test]
    public function membuka_tautan_rujukan_mencatat_satu_klik(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate, '/pelatihan');

        $click = AffiliateClick::sole();

        $this->assertSame($affiliate->id, $click->affiliate_id);
        $this->assertSame('pelatihan', $click->landing_path);
        $this->assertSame('ponsel', $click->device);
    }

    #[Test]
    public function tautan_tanpa_kode_tidak_mencatat_apa_pun(): void
    {
        Affiliate::factory()->create();

        $this->withHeaders(['User-Agent' => self::PERAMBAN])->get('/pelatihan');

        $this->assertDatabaseCount('affiliate_clicks', 0);
    }

    #[Test]
    public function kode_asing_tidak_mencatat_klik(): void
    {
        $this->withHeaders(['User-Agent' => self::PERAMBAN])->get('/?ref=BUKANKODE');

        $this->assertDatabaseCount('affiliate_clicks', 0);
    }

    /**
     * Tanpa penyaring ini, kunjungan robot membengkakkan jumlah klik dan
     * membuat tingkat konversi tampak jauh lebih buruk daripada
     * kenyataannya.
     */
    #[Test]
    public function kunjungan_perayap_tidak_dihitung(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate, '/', ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)']);

        $this->assertDatabaseCount('affiliate_clicks', 0);
    }

    /**
     * Alamat IP dan user agent adalah data pribadi. Yang tersimpan hanya
     * hash bergaram harian — cukup menghitung pengunjung unik hari itu,
     * dan tidak dapat dipakai menelusuri seseorang.
     */
    #[Test]
    public function ip_dan_user_agent_tidak_disimpan_apa_adanya(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate);

        $click = AffiliateClick::sole();

        foreach ($click->getAttributes() as $nilai) {
            $this->assertStringNotContainsString('127.0.0.1', (string) $nilai);
            $this->assertStringNotContainsString('Mozilla', (string) $nilai);
            $this->assertStringNotContainsString('iPhone', (string) $nilai);
        }

        $this->assertSame(64, mb_strlen($click->visitor_hash));
    }

    #[Test]
    public function asal_kedatangan_disederhanakan_dari_perujuk(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate, '/', ['referer' => 'https://l.instagram.com/?u=xyz&e=rahasia']);

        $click = AffiliateClick::sole();

        $this->assertSame('instagram', $click->source);
        // Parameter milik situs lain tidak ikut tersimpan.
        $this->assertStringNotContainsString('rahasia', $click->source);
    }

    #[Test]
    public function tanpa_perujuk_dihitung_sebagai_langsung(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate);

        $this->assertSame('langsung', AffiliateClick::sole()->source);
    }

    /**
     * Apex dan `www.` adalah situs yang sama bagi kita.
     *
     * Host kanonis di APP_URL berpindah mengikuti pengalihan Cloudflare;
     * membandingkan perujuk dengan host mentahnya membuat perpindahan
     * itu mengubah laporan afiliat — kunjungan dari halaman kita sendiri
     * tiba-tiba terhitung sebagai sumber luar.
     */
    #[Test]
    public function rujukan_dari_situs_sendiri_tetap_langsung_di_apex_maupun_www(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate, '/', ['referer' => 'https://academykita.co.id/pelatihan']);
        $this->assertSame('langsung', AffiliateClick::sole()->source);
    }

    /**
     * Satu kali membuka tautan = satu klik, berapa pun permintaan yang
     * menyusul di baliknya.
     *
     * Permintaan prop tertunda Inertia menuju URL yang SAMA, lengkap
     * dengan `?ref=`. Beranda punya dua grup `defer`, sehingga sebelum
     * penyaring ini satu kali membuka tautan rujukan menghasilkan TIGA
     * baris klik — jumlahnya menggelembung tiga kali lipat dan tingkat
     * konversinya tampak tiga kali lebih buruk daripada kenyataannya.
     * Ketahuan di produksi, bukan di sini.
     */
    #[Test]
    public function permintaan_prop_tertunda_tidak_dihitung_sebagai_klik_tambahan(): void
    {
        $affiliate = Affiliate::factory()->create();

        // Pemuatan halaman penuh.
        $this->klik($affiliate);

        // Dua permintaan susulan Inertia ke URL yang sama.
        foreach (['featuredSchemes', 'testimonials'] as $prop) {
            $this->withHeaders([
                'User-Agent' => self::PERAMBAN,
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'public/home',
                'X-Inertia-Partial-Data' => $prop,
            ])->get('/?ref='.$affiliate->code);
        }

        $this->assertDatabaseCount('affiliate_clicks', 1);
    }

    /**
     * Cookie-nya TETAP dipasang pada permintaan Inertia. Yang disaring
     * hanya pencatatan kliknya — pengunjung yang masuk lewat navigasi
     * dalam aplikasi tetap harus terbawa rujukannya.
     */
    #[Test]
    public function permintaan_inertia_tetap_memasang_cookie_rujukan(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->withHeaders([
            'User-Agent' => self::PERAMBAN,
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'public/home',
            'X-Inertia-Partial-Data' => 'testimonials',
        ])
            ->get('/?ref='.$affiliate->code)
            ->assertCookie(CaptureReferral::COOKIE, $affiliate->code);
    }

    // --- Angka ----------------------------------------------------------

    /**
     * Memuat ulang halaman bukan klik baru.
     *
     * Keluhan nyata dari produksi: angka klik terus naik setiap kali
     * halaman dibuka ulang. Afiliat yang memeriksa tautannya sendiri
     * beberapa kali sudah cukup membuat angkanya salah.
     */
    #[Test]
    public function kunjungan_berulang_pengunjung_yang_sama_dihitung_sekali(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate);
        $this->klik($affiliate);
        $this->klik($affiliate);

        $stats = app(AffiliateStatistics::class)->for($affiliate);

        $this->assertSame(1, $stats['summary']['clicks']);
        $this->assertSame(1, $stats['summary']['uniqueVisitors']);
    }

    /**
     * Pengunjung berbeda tetap terhitung terpisah. Tanpa tes ini,
     * penjeda kunjungan berulang dapat menelan seluruh klik orang lain.
     */
    #[Test]
    public function pengunjung_berbeda_dihitung_terpisah(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate);
        $this->klikPengunjungBaru($affiliate);

        $stats = app(AffiliateStatistics::class)->for($affiliate);

        $this->assertSame(2, $stats['summary']['clicks']);
        $this->assertSame(2, $stats['summary']['uniqueVisitors']);
    }

    /**
     * Setelah jeda lewat, kunjungan berikutnya adalah klik baru —
     * orang yang kembali besok memang datang lagi.
     */
    #[Test]
    public function kunjungan_setelah_jeda_dihitung_sebagai_klik_baru(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate);

        AffiliateClick::query()->update(['created_at' => now()->subHours(2)]);

        $this->klik($affiliate);

        $this->assertDatabaseCount('affiliate_clicks', 2);
    }

    /**
     * Inti perhitungannya. Satu orang membuka tautan lima kali lalu
     * mendaftar sekali: konversinya 100%, bukan 20%.
     */
    #[Test]
    public function tingkat_konversi_dihitung_dari_pengunjung_unik(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate);
        $this->klik($affiliate);
        $this->klik($affiliate);

        AffiliateReferral::factory()->create(['affiliate_id' => $affiliate->id]);

        $stats = app(AffiliateStatistics::class)->for($affiliate);

        $this->assertSame(1, $stats['summary']['uniqueVisitors']);
        $this->assertSame('100.0', $stats['summary']['conversionRate']);
    }

    #[Test]
    public function tanpa_klik_tingkat_konversi_nol_bukan_galat(): void
    {
        $stats = app(AffiliateStatistics::class)->for(Affiliate::factory()->create());

        $this->assertSame('0.0', $stats['summary']['conversionRate']);
        $this->assertSame(0, $stats['summary']['clicks']);
    }

    /**
     * Hari tanpa klik tetap muncul sebagai nol. Deret yang melompati hari
     * kosong memampatkan sumbu waktunya dan membuat grafiknya berbohong.
     */
    #[Test]
    public function deret_harian_memuat_hari_kosong(): void
    {
        $affiliate = Affiliate::factory()->create();

        $stats = app(AffiliateStatistics::class)->for($affiliate, days: 7);

        $this->assertCount(7, $stats['daily']);
        $this->assertSame(0, $stats['daily'][0]['clicks']);
        $this->assertSame(now()->toDateString(), $stats['daily'][6]['date']);
    }

    #[Test]
    public function klik_di_luar_periode_tidak_ikut_dihitung(): void
    {
        $affiliate = Affiliate::factory()->create();

        AffiliateClick::factory()->for($affiliate)->create(['created_at' => now()->subDays(40)]);
        AffiliateClick::factory()->for($affiliate)->create(['created_at' => now()]);

        $stats = app(AffiliateStatistics::class)->for($affiliate, days: 30);

        $this->assertSame(1, $stats['summary']['clicks']);
        // Angka sepanjang masa tetap menghitung keduanya.
        $this->assertSame(2, $stats['summary']['clicksAllTime']);
    }

    #[Test]
    public function rincian_asal_terurut_dari_terbanyak(): void
    {
        $affiliate = Affiliate::factory()->create();

        AffiliateClick::factory()->for($affiliate)->count(3)->create(['source' => 'whatsapp']);
        AffiliateClick::factory()->for($affiliate)->create(['source' => 'instagram']);

        $sources = app(AffiliateStatistics::class)->for($affiliate)['sources'];

        $this->assertSame('whatsapp', $sources[0]['name']);
        $this->assertSame(3, $sources[0]['clicks']);
        $this->assertSame('instagram', $sources[1]['name']);
    }

    #[Test]
    public function klik_afiliat_lain_tidak_bocor_ke_statistik_ini(): void
    {
        $affiliate = Affiliate::factory()->create();
        $lain = Affiliate::factory()->create();

        AffiliateClick::factory()->for($lain)->count(5)->create();

        $this->assertSame(0, app(AffiliateStatistics::class)->for($affiliate)['summary']['clicks']);
    }

    // --- Halaman --------------------------------------------------------

    #[Test]
    public function afiliat_menerima_statistik_pada_permintaan_tertunda(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->klik($affiliate, '/pelatihan');

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'), [
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'affiliate/dashboard',
                'X-Inertia-Partial-Data' => 'statistics',
            ])
            ->assertOk()
            ->assertJsonPath('props.statistics.summary.clicks', 1)
            ->assertJsonStructure([
                'props' => ['statistics' => ['daily', 'sources', 'landingPages', 'devices', 'earnings']],
            ]);
    }
}
