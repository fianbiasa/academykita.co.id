<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Faq;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tag SEO harus ada di HTML yang dikirim server, bukan hanya setelah
 * JavaScript berjalan.
 *
 * Inertia menulis <head> dari sisi klien, sedangkan WhatsApp, Facebook,
 * LinkedIn, dan X tidak menjalankan JavaScript sama sekali. Seluruh tes di
 * berkas ini memeriksa HTML mentah — bila suatu saat tag-tag ini kembali
 * hanya dirender React, tesnya gagal.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function beranda_mengirim_judul_deskripsi_dan_canonical_dari_server(): void
    {
        $response = $this->get('/')->assertOk();

        /*
         * Judulnya dibandingkan setelah entitas HTML dipulihkan, bukan apa
         * adanya. Server dev Vite mengaktifkan SSR Inertia, sehingga tag
         * <head> dirender React dan lolos-escape-nya berbeda dari Blade.
         * Yang harus sama di kedua mode adalah teksnya.
         */
        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression('/<title[^>]*>(.+?)<\/title>/s', $html);
        preg_match('/<title[^>]*>(.+?)<\/title>/s', $html, $cocok);

        $this->assertSame(
            (string) setting('seo.title'),
            html_entity_decode($cocok[1], ENT_QUOTES | ENT_HTML5),
        );
        $response->assertSee('name="description"', false);
        $response->assertSee('rel="canonical" href="'.url('/').'"', false);
    }

    #[Test]
    public function beranda_memuat_open_graph_dan_twitter_card(): void
    {
        $response = $this->get('/')->assertOk();

        foreach ([
            'property="og:title"',
            'property="og:description"',
            'property="og:url"',
            'property="og:site_name"',
            'property="og:locale"',
            'name="twitter:card"',
            'name="twitter:title"',
        ] as $tag) {
            $response->assertSee($tag, false);
        }
    }

    #[Test]
    public function beranda_memuat_structured_data_organisasi(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('EducationalOrganization', false);
    }

    /**
     * Judul yang sama di setiap halaman adalah cacat SEO klasik, dan itulah
     * keadaan sebelum metadata dipindahkan ke server.
     */
    #[Test]
    public function setiap_halaman_punya_judul_dan_canonical_sendiri(): void
    {
        $halaman = ['/', '/pelatihan', '/jadwal', '/blog', '/pengajar', '/mitra', '/faq', '/kontak', '/tentang-kami'];

        $judul = [];

        foreach ($halaman as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertIsString($html);
            $this->assertMatchesRegularExpression('/<title data-inertia>(.+?)<\/title>/', $html, "Tanpa judul: {$url}");
            $this->assertStringContainsString('rel="canonical" href="'.url($url).'"', $html, "Canonical salah: {$url}");

            preg_match('/<title data-inertia>(.+?)<\/title>/', $html, $cocok);
            $judul[$url] = $cocok[1];
        }

        $this->assertCount(count($halaman), array_unique($judul), 'Ada halaman yang berbagi judul yang sama.');
    }

    #[Test]
    public function detail_skema_memuat_structured_data_course_dan_breadcrumb(): void
    {
        $scheme = TrainingScheme::factory()->create(['is_published' => true]);

        $response = $this->get('/pelatihan/'.$scheme->slug)->assertOk();

        $response->assertSee('"@type":"Course"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
        $response->assertSee('<title data-inertia>'.e($scheme->name), false);
    }

    #[Test]
    public function faq_memuat_structured_data_faqpage(): void
    {
        Faq::create([
            'group' => 'umum',
            'question' => 'Apakah sertifikatnya diakui?',
            'answer' => 'Ya, diterbitkan lembaga sertifikasi resmi.',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $this->get('/faq')
            ->assertOk()
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Apakah sertifikatnya diakui?', false);
    }

    /**
     * Nilai yang memuat </script> akan menutup blok JSON-LD lebih awal dan
     * sisanya dieksekusi peramban sebagai skrip. JSON_HEX_TAG mencegahnya.
     */
    #[Test]
    public function structured_data_tidak_dapat_keluar_dari_blok_skrip(): void
    {
        Faq::create([
            'group' => 'umum',
            'question' => '</script><script>alert(1)</script>',
            'answer' => 'Jawaban.',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $html = (string) $this->get('/faq')->assertOk()->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertStringContainsString('</script', $html);
    }
}
