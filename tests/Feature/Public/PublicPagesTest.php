<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Database\Seeders\KitaPersonnelSeeder;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            SettingSeeder::class,
            TrainingCatalogSeeder::class,
            KitaPersonnelSeeder::class,
            DemoContentSeeder::class,
        ]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function publicPages(): array
    {
        return [
            'beranda' => ['/', 'public/home'],
            'tentang kami' => ['/tentang-kami', 'public/about'],
            'katalog skema' => ['/pelatihan', 'public/schemes/index'],
            'jadwal' => ['/jadwal', 'public/batches/index'],
            'blog' => ['/blog', 'public/blog/index'],
            'pengajar' => ['/pengajar', 'public/mentors/index'],
            'mitra' => ['/mitra', 'public/partners'],
            'faq' => ['/faq', 'public/faq'],
            'kontak' => ['/kontak', 'public/contact'],
            'pelatihan perusahaan' => ['/pelatihan-perusahaan', 'public/corporate'],
        ];
    }

    #[Test]
    #[DataProvider('publicPages')]
    public function halaman_publik_dapat_diakses_tamu(string $uri, string $component): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component($component));
    }

    #[Test]
    public function detail_skema_menampilkan_data_resmi(): void
    {
        $scheme = TrainingScheme::where('code', 'AK3U')->sole();

        $this->get("/pelatihan/{$scheme->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/schemes/show')
                ->where('scheme.code', 'AK3U')
                ->where('scheme.name', 'Ahli K3 Umum')
                ->where('scheme.certificationBody', 'Kemnaker RI'));
    }

    #[Test]
    public function skema_belum_terbit_tidak_dapat_diakses(): void
    {
        $scheme = TrainingScheme::factory()->unpublished()->create();

        $this->get("/pelatihan/{$scheme->slug}")->assertNotFound();
    }

    #[Test]
    public function skema_belum_terbit_tidak_muncul_di_katalog(): void
    {
        $hidden = TrainingScheme::factory()->unpublished()->create(['name' => 'Skema Rahasia']);

        $this->get('/pelatihan')
            ->assertOk()
            ->assertDontSee($hidden->name);
    }

    #[Test]
    public function batch_privat_perusahaan_tidak_muncul_di_jadwal_publik(): void
    {
        $this->get('/jadwal')
            ->assertOk()
            ->assertDontSee('INHOUSE-2026-01');
    }

    #[Test]
    public function batch_privat_perusahaan_tidak_dapat_dibuka_langsung(): void
    {
        $batch = Batch::whereNotNull('company_id')->sole();

        $this->get("/jadwal/{$batch->code}")->assertNotFound();
    }

    #[Test]
    public function batch_draf_tidak_dapat_dibuka(): void
    {
        $batch = Batch::factory()->draft()->create();

        $this->get("/jadwal/{$batch->code}")->assertNotFound();
    }

    #[Test]
    public function artikel_draf_tidak_dapat_dibuka(): void
    {
        $post = Post::where('status', 'draft')->sole();

        $this->get("/blog/{$post->slug}")->assertNotFound();
    }

    #[Test]
    public function artikel_terjadwal_belum_dapat_dibuka(): void
    {
        $post = Post::where('status', 'published')
            ->where('published_at', '>', now())
            ->sole();

        $this->get("/blog/{$post->slug}")->assertNotFound();
    }

    #[Test]
    public function membuka_artikel_menambah_penghitung_kunjungan(): void
    {
        $post = Post::live()->firstOrFail();
        $before = $post->views_count;

        $this->get("/blog/{$post->slug}")->assertOk();

        $this->assertSame($before + 1, $post->fresh()->views_count);
    }

    #[Test]
    public function halaman_statis_terbit_dapat_diakses(): void
    {
        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('public/page'));
    }

    #[Test]
    public function halaman_statis_draf_tidak_dapat_diakses(): void
    {
        Page::create([
            'title' => 'Draf Internal',
            'slug' => 'draf-internal',
            'content' => '<p>rahasia</p>',
            'status' => 'draft',
        ]);

        $this->get('/draf-internal')->assertNotFound();
    }

    #[Test]
    public function data_legalitas_dibagikan_ke_setiap_halaman(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('company.nib', '14082600101990001')
                ->where('company.ahuNumber', 'AHU-A112026.AH.01.30.TAHUN 2026')
                ->where('company.legalName', 'PT Kompetensi Indonesia Training Academy'));
    }

    #[Test]
    public function pola_halaman_statis_tidak_menelan_area_kerja(): void
    {
        // /admin, /mentor, /peserta harus tetap mengarah ke area masing-masing,
        // bukan tertangkap route catch-all halaman statis.
        foreach (['/admin', '/mentor', '/peserta'] as $area) {
            $this->get($area)->assertRedirect('/login');
        }
    }
}
