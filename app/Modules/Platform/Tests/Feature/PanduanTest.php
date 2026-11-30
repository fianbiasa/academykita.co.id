<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Support\PanduanIndex;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Panduan area kerja di /docs.
 *
 * Bukan bacaan publik. Isinya menjelaskan cara kerja bagian dalam
 * lembaga — ambang verifikasi, siapa boleh menyetujui apa, dan apa yang
 * terjadi bila kredensial dibiarkan kosong — dan itu bukan bacaan calon
 * peserta maupun mesin pencari.
 */
class PanduanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function tamu_dialihkan_ke_halaman_masuk(): void
    {
        $this->get('/docs')->assertRedirect(route('login'));
    }

    #[Test]
    public function peserta_tidak_dapat_membaca_panduan(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get('/docs')
            ->assertForbidden();
    }

    #[Test]
    public function mentor_tidak_dapat_membaca_panduan(): void
    {
        $this->actingAs(User::factory()->mentor()->create())
            ->get('/docs')
            ->assertForbidden();
    }

    #[Test]
    public function staf_dapat_membaca_panduan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/docs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('docs/index'));
    }

    /**
     * Kelompok "Sistem" hanya milik Owner, sama seperti di sidebar:
     * tidak ada gunanya staf membaca panduan halaman yang tidak dapat
     * ia buka — dan panduan Integrasi menjelaskan di mana kredensial
     * pembayaran disimpan.
     */
    #[Test]
    public function staf_tidak_melihat_kelompok_sistem(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/docs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where(
                'groups',
                fn (Collection $groups): bool => ! $groups->pluck('label')->contains('Sistem'),
            ));
    }

    #[Test]
    public function staf_tidak_dapat_membuka_panduan_milik_owner(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/docs/integrasi')
            ->assertNotFound();
    }

    #[Test]
    public function owner_dapat_membuka_panduan_sistem(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/docs/integrasi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('docs/show')
                ->where('page.title', 'Integrasi'));
    }

    #[Test]
    public function slug_yang_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/docs/tidak-ada-panduannya')
            ->assertNotFound();
    }

    /**
     * Pagar yang sebenarnya: /docs hanya satu segmen di akar, persis
     * bentuk yang ditelan catch-all `{page}` milik modul Content. Ketika
     * itu terjadi, gejalanya bukan galat melainkan halaman statis "tidak
     * ditemukan" — dan panduannya lenyap tanpa satu pun pesan.
     */
    #[Test]
    public function docs_tidak_tertelan_catch_all_halaman_statis(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/docs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('docs/index'));
    }

    /**
     * Daftar isi dan berkasnya mudah berpisah: satu entri ditambahkan,
     * berkasnya lupa dibuat, dan tautannya menjadi 404 yang hanya
     * ditemukan pembacanya.
     */
    #[Test]
    public function setiap_entri_daftar_isi_punya_berkasnya(): void
    {
        $hilang = array_values(array_filter(
            PanduanIndex::allSlugs(),
            fn (string $slug): bool => ! is_file(resource_path("panduan/{$slug}.md")),
        ));

        $this->assertSame([], $hilang, sprintf(
            'Berkas panduan belum dibuat untuk: %s.',
            implode(', ', $hilang),
        ));
    }

    /**
     * Dan sebaliknya: berkas yang tidak terdaftar tidak akan pernah
     * terbaca siapa pun.
     */
    #[Test]
    public function setiap_berkas_terdaftar_di_daftar_isi(): void
    {
        $terdaftar = PanduanIndex::allSlugs();

        $yatim = array_values(array_diff(
            array_map(
                fn (string $path): string => basename($path, '.md'),
                (array) glob(resource_path('panduan/*.md')),
            ),
            $terdaftar,
        ));

        $this->assertSame([], $yatim, sprintf(
            'Berkas panduan ini tidak ada di PanduanIndex: %s.',
            implode(', ', $yatim),
        ));
    }

    /**
     * Setiap halaman benar-benar terbuka dan menghasilkan isi. Markdown
     * yang rusak atau judul yang hilang hanya terlihat ketika halamanya
     * dirender.
     */
    #[Test]
    public function seluruh_panduan_terbuka_dan_berisi(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (PanduanIndex::allSlugs() as $slug) {
            $this->actingAs($owner)
                ->get("/docs/{$slug}")
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('docs/show')
                    ->where('html', fn (string $html): bool => str_contains($html, '<h2>'))
                    ->etc());
        }
    }
}
