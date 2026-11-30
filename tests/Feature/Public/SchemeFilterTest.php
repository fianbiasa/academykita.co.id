<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penyaring lembaga sertifikasi di halaman daftar skema.
 *
 * Lembaga berpindah dari enum ke tabel. Yang dijaga di sini adalah
 * alamatnya: `?lembaga=bnsp` sudah terindeks mesin pencari dan dapat
 * dibagikan, jadi slug lamanya harus tetap menyaring hal yang sama.
 */
class SchemeFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function schemeFor(string $slug, string $name): TrainingScheme
    {
        return TrainingScheme::factory()->create([
            'name' => $name,
            'is_published' => true,
            'certification_body_id' => CertificationBody::query()->where('slug', $slug)->value('id'),
        ]);
    }

    #[Test]
    public function slug_lama_tetap_menyaring_skema_yang_sama(): void
    {
        $this->schemeFor('bnsp', 'Skema BNSP');
        $this->schemeFor('kemnaker', 'Skema Kemnaker');

        $this->get(route('schemes.index', ['lembaga' => 'bnsp']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('schemes.data', 1)
                ->where('schemes.data.0.name', 'Skema BNSP'),
            );
    }

    /**
     * Lembaga yang baru ditambah staf harus langsung dapat menyaring.
     * Dulu daftarnya tetap di kode, sehingga nama baru akan terbit tanpa
     * pernah muncul di penyaring.
     */
    #[Test]
    public function lembaga_baru_ikut_menyaring_dan_muncul_sebagai_pilihan(): void
    {
        $baru = CertificationBody::factory()->create([
            'name' => 'LSP Nusantara',
            'slug' => 'lsp-nusantara',
        ]);

        $this->schemeFor('bnsp', 'Skema BNSP');
        TrainingScheme::factory()->create([
            'name' => 'Skema LSP',
            'is_published' => true,
            'certification_body_id' => $baru->id,
        ]);

        $this->get(route('schemes.index', ['lembaga' => 'lsp-nusantara']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('schemes.data', 1)
                ->where('schemes.data.0.name', 'Skema LSP')
                ->where('schemes.data.0.certificationBody', 'LSP Nusantara')
                ->has('bodies', fn (Assert $bodies) => $bodies
                    ->where('0.value', 'bnsp')
                    ->etc(),
                ),
            );
    }

    /**
     * Slug yang tidak dikenal tidak boleh menjatuhkan halamannya, dan
     * tidak boleh pula diam-diam menampilkan seluruh katalog seolah
     * penyaringnya tidak ada.
     */
    #[Test]
    public function slug_tak_dikenal_menghasilkan_daftar_kosong(): void
    {
        $this->schemeFor('bnsp', 'Skema BNSP');

        $this->get(route('schemes.index', ['lembaga' => 'tidak-ada']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('schemes.data', 0));
    }

    #[Test]
    public function tanpa_penyaring_seluruh_skema_terbit_tampil(): void
    {
        $this->schemeFor('bnsp', 'Skema BNSP');
        $this->schemeFor('kemnaker', 'Skema Kemnaker');

        $this->get(route('schemes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('schemes.data', 2));
    }
}
