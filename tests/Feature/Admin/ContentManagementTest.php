<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Faq;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Partner;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\PostCategory;
use App\Modules\Content\Models\Testimonial;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class, TrainingCatalogSeeder::class]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function contentPages(): array
    {
        return [
            'bidang' => ['/admin/bidang'],
            'taksonomi' => ['/admin/taksonomi'],
            'testimoni' => ['/admin/testimoni'],
            'mitra' => ['/admin/mitra'],
            'faq' => ['/admin/faq'],
            'halaman' => ['/admin/halaman'],
        ];
    }

    #[Test]
    #[DataProvider('contentPages')]
    public function staf_dapat_membuka_halaman_konten(string $uri): void
    {
        $this->actingAs(User::factory()->staff()->create())->get($uri)->assertOk();
    }

    #[Test]
    #[DataProvider('contentPages')]
    public function peserta_ditolak_di_halaman_konten(string $uri): void
    {
        $this->actingAs(User::factory()->role(UserRole::Participant)->create())
            ->get($uri)
            ->assertForbidden();
    }

    #[Test]
    public function bidang_yang_masih_dipakai_skema_tidak_dapat_dihapus(): void
    {
        $field = TrainingField::has('schemes')->firstOrFail();

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/bidang/{$field->id}")
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($field);
    }

    #[Test]
    public function bidang_kosong_dapat_dihapus(): void
    {
        $field = TrainingField::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/bidang/{$field->id}")
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($field);
    }

    #[Test]
    public function slug_halaman_statis_tidak_boleh_menabrak_prefiks_sistem(): void
    {
        $response = $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/halaman', [
                'title' => 'Penyusup',
                'slug' => 'admin',
                'content' => '<p>isi</p>',
                'status' => 'published',
            ]);

        $response->assertSessionHasErrors('slug');
        $this->assertSame(0, Page::count());
    }

    #[Test]
    public function slug_halaman_statis_menolak_format_tidak_valid(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/halaman', [
                'title' => 'Judul',
                'slug' => 'Slug Dengan Spasi',
                'content' => '<p>isi</p>',
                'status' => 'published',
            ])
            ->assertSessionHasErrors('slug');
    }

    #[Test]
    public function halaman_statis_dapat_dibuat_dan_langsung_tayang(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/halaman', [
                'title' => 'Kebijakan Pengembalian',
                'slug' => 'kebijakan-pengembalian',
                'content' => '<p>Ketentuan pengembalian biaya pelatihan.</p>',
                'status' => 'published',
            ])
            ->assertSessionHasNoErrors();

        $this->get('/kebijakan-pengembalian')->assertOk();
    }

    #[Test]
    public function mitra_menolak_masa_berlaku_mou_sebelum_tanggal_tanda_tangan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/mitra', [
                'name' => 'LSP Uji',
                'type' => 'lsp',
                'mou_signed_at' => '2026-06-01',
                'mou_expires_at' => '2026-01-01',
            ])
            ->assertSessionHasErrors('mou_expires_at');
    }

    #[Test]
    public function testimoni_tersimpan_dan_tampil_di_situs_publik(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/testimoni', [
                'name' => 'Agus Wijaya',
                'job_title' => 'Safety Officer',
                'company_name' => 'PT Konstruksi Jaya',
                'content' => 'Pelatihannya sangat aplikatif dan langsung bisa dipakai di lapangan.',
                'rating' => 5,
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Testimonial::count());
        $this->get('/')->assertOk();
    }

    #[Test]
    public function faq_yang_disembunyikan_tidak_tampil_publik(): void
    {
        Faq::create([
            'group' => 'umum',
            'question' => 'Pertanyaan tersembunyi?',
            'answer' => 'Jawaban internal.',
            'is_published' => false,
        ]);

        $this->get('/faq')->assertOk()->assertDontSee('Pertanyaan tersembunyi?');
    }

    #[Test]
    public function kategori_yang_masih_dipakai_artikel_tidak_dapat_dihapus(): void
    {
        $category = PostCategory::factory()->create();
        Post::factory()->create([
            'post_category_id' => $category->id,
            'author_id' => User::factory()->staff()->create()->id,
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/taksonomi/kategori/{$category->id}")
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($category);
    }

    #[Test]
    public function mitra_tersembunyi_tidak_tampil_di_halaman_mitra(): void
    {
        Partner::create([
            'name' => 'Mitra Rahasia',
            'type' => 'lsp',
            'is_published' => false,
        ]);

        $this->get('/mitra')->assertOk()->assertDontSee('Mitra Rahasia');
    }

    #[Test]
    public function unggahan_sampul_skema_tersimpan_dengan_nama_teracak(): void
    {
        Storage::fake('public');

        $scheme = TrainingScheme::first();

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/skema/{$scheme->id}", [
                'training_field_id' => $scheme->training_field_id,
                'code' => $scheme->code,
                'name' => $scheme->name,
                'slug' => $scheme->slug,
                'certification_body' => $scheme->certification_body->value,
                'thumbnail' => UploadedFile::fake()->image('foto asli saya.jpg', 800, 450),
            ])
            ->assertSessionHasNoErrors();

        $path = $scheme->fresh()->thumbnail_path;

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringNotContainsString('foto asli saya', $path);
        $this->assertStringStartsWith('skema/thumbnail/', $path);
    }

    #[Test]
    public function unggahan_sampul_menolak_berkas_bukan_gambar(): void
    {
        Storage::fake('public');

        $scheme = TrainingScheme::first();

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/skema/{$scheme->id}", [
                'training_field_id' => $scheme->training_field_id,
                'code' => $scheme->code,
                'name' => $scheme->name,
                'slug' => $scheme->slug,
                'certification_body' => $scheme->certification_body->value,
                'thumbnail' => UploadedFile::fake()->create('skrip.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('thumbnail');

        $this->assertNull($scheme->fresh()->thumbnail_path);
    }
}
