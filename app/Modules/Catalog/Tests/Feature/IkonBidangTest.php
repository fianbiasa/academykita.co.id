<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Tests\Feature;

use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ikon bidang pelatihan sampai ke beranda, dan sampai SEGERA.
 *
 * Dua kegagalan terpisah pernah menghasilkan gejala yang sama persis —
 * staf mengganti ikon, halaman admin berkata tersimpan, beranda tetap
 * sama, dan tidak ada galat di mana pun.
 *
 * Yang pertama: beranda memilih ikonnya dari tabel slug yang ditulis
 * keras dan tidak pernah membaca kolom `icon` sama sekali. Yang kedua:
 * daftar bidang disimpan di cache selama satu jam tanpa ada yang
 * mengosongkannya ketika bidangnya disunting.
 */
class IkonBidangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function nama_ikon_yang_tersimpan_dikirim_ke_beranda(): void
    {
        TrainingField::factory()->create([
            'name' => 'Bidang Migas',
            'slug' => 'bidang-migas',
            'icon' => 'fuel',
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('fields.0.icon', 'fuel')
                ->etc());
    }

    #[Test]
    public function mengganti_ikon_langsung_terlihat_di_beranda(): void
    {
        $bidang = TrainingField::factory()->create([
            'slug' => 'bidang-uji',
            'icon' => 'hard-hat',
            'is_published' => true,
        ]);

        // Permintaan pertama menghangatkan cache beranda.
        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('fields.0.icon', 'hard-hat')->etc());

        $bidang->update(['icon' => 'brick-wall']);

        /*
         * Tanpa pengosongan cache di model, asersi ini masih membaca
         * 'hard-hat' sampai satu jam berlalu — dan staf menyimpulkan
         * bahwa penggantian ikon tidak berfungsi.
         */
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('fields.0.icon', 'brick-wall')->etc());
    }

    #[Test]
    public function bidang_tanpa_ikon_tetap_dikirim_tanpa_merusak_beranda(): void
    {
        TrainingField::factory()->create([
            'slug' => 'bidang-tanpa-ikon',
            'icon' => null,
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('fields.0.icon', null)->etc());
    }

    #[Test]
    public function bidang_baru_mengubah_hitungan_di_beranda(): void
    {
        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('stats.fields', 0)->etc());

        TrainingField::factory()->create(['is_published' => true]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('stats.fields', 1)->etc());
    }

    #[Test]
    public function nama_ikon_yang_tidak_dikenali_lucide_ditolak_saat_disimpan(): void
    {
        $this->actingAs($this->staf());

        $this->from(route('admin.fields.index'))
            ->post(route('admin.fields.store'), [
                'name' => 'Bidang Konstruksi',
                'slug' => 'bidang-konstruksi',
                'icon' => 'helmet-safety',
                'is_published' => true,
            ])
            ->assertSessionHasErrors('icon');

        $this->assertDatabaseCount('training_fields', 0);
    }

    #[Test]
    public function nama_ikon_lucide_yang_benar_tersimpan(): void
    {
        $this->actingAs($this->staf());

        $this->post(route('admin.fields.store'), [
            'name' => 'Bidang Konstruksi',
            'slug' => 'bidang-konstruksi',
            'icon' => 'hard-hat',
            'is_published' => true,
        ])->assertSessionHasNoErrors();

        $this->assertSame('hard-hat', TrainingField::firstOrFail()->icon);
    }

    #[Test]
    public function ikon_yang_salah_tidak_bisa_diselipkan_lewat_penyuntingan(): void
    {
        $bidang = TrainingField::factory()->create(['icon' => 'hard-hat']);

        $this->actingAs($this->staf())
            ->put(route('admin.fields.update', $bidang), [
                'name' => $bidang->name,
                'slug' => $bidang->slug,
                'icon' => 'circle-person-arms-spread',
            ])
            ->assertSessionHasErrors('icon');

        $this->assertSame('hard-hat', $bidang->fresh()->icon);
    }

    #[Test]
    public function bidang_boleh_disimpan_tanpa_ikon(): void
    {
        $this->actingAs($this->staf());

        $this->post(route('admin.fields.store'), [
            'name' => 'Bidang Tanpa Ikon',
            'slug' => 'bidang-tanpa-ikon',
        ])->assertSessionHasNoErrors();

        $this->assertNull(TrainingField::firstOrFail()->icon);
    }

    private function staf(): User
    {
        return User::factory()->create(['role' => UserRole::Staff]);
    }
}
