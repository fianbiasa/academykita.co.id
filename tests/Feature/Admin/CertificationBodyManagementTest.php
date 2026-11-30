<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Pengelolaan lembaga sertifikasi dari panel admin.
 *
 * Sebelumnya keempat lembaga adalah case enum, sehingga menambah satu
 * nama menuntut rilis kode. Yang paling penting dijaga di sini bukan
 * kemampuan menambahnya, melainkan bahwa lembaga yang masih dipakai skema
 * tidak dapat hilang — skema tanpa penerbit akan tampil tanpa keterangan
 * sertifikat di halaman publiknya.
 */
class CertificationBodyManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'LSP Nusantara Mandiri',
            'name_en' => 'LSP Nusantara Mandiri',
            'slug' => 'lsp-nusantara',
            'description' => 'Lembaga sertifikasi profesi mitra KITA.',
            'sort_order' => 5,
        ], $override);
    }

    #[Test]
    public function tamu_dialihkan_ke_halaman_masuk(): void
    {
        $this->get(route('admin.certification-bodies.index'))
            ->assertRedirect(route('login'));
    }

    #[Test]
    #[TestWith(['participant'])]
    #[TestWith(['mentor'])]
    public function peran_di_luar_staf_ditolak(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create())
            ->post(route('admin.certification-bodies.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseMissing('certification_bodies', ['slug' => 'lsp-nusantara']);
    }

    #[Test]
    public function staf_dapat_menambah_lembaga(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.certification-bodies.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('certification_bodies', [
            'name' => 'LSP Nusantara Mandiri',
            'slug' => 'lsp-nusantara',
            'sort_order' => 5,
        ]);
    }

    /**
     * Lembaga yang baru ditambah harus langsung dapat dipilih skema.
     * Tanpa ini, menambahnya berhasil tetapi tidak berguna.
     */
    #[Test]
    public function lembaga_baru_langsung_tersedia_di_formulir_skema(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('admin.certification-bodies.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $baru = CertificationBody::query()->where('slug', 'lsp-nusantara')->sole();

        $this->actingAs($staff)
            ->get(route('admin.schemes.create'))
            ->assertOk()
            ->assertSee('LSP Nusantara Mandiri');

        $this->assertNotNull($baru->id);
    }

    #[Test]
    #[TestWith([['name' => ''], 'name'])]
    #[TestWith([['slug' => ''], 'slug'])]
    #[TestWith([['slug' => 'Huruf Besar Dan Spasi'], 'slug'])]
    #[TestWith([['slug' => 'bnsp'], 'slug'])]
    public function masukan_tidak_sah_ditolak(array $override, string $field): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.certification-bodies.store'), $this->payload($override))
            ->assertSessionHasErrors($field);
    }

    #[Test]
    public function slug_tidak_boleh_mengandung_huruf_besar(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.certification-bodies.store'), $this->payload(['slug' => 'LSP-Baru']))
            ->assertSessionHasErrors([
                'slug' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            ]);
    }

    #[Test]
    public function staf_dapat_mengubah_lembaga(): void
    {
        $body = CertificationBody::factory()->create(['name' => 'Nama Lama']);

        $this->actingAs(User::factory()->staff()->create())
            ->put(
                route('admin.certification-bodies.update', $body->id),
                $this->payload(['name' => 'Nama Baru', 'slug' => $body->slug]),
            )
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $body->refresh()->name);
    }

    #[Test]
    public function lembaga_tanpa_skema_dapat_dihapus(): void
    {
        $body = CertificationBody::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.certification-bodies.destroy', $body->id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('certification_bodies', ['id' => $body->id]);
    }

    /**
     * Pagar yang paling menentukan. Tanpa ini, menghapus satu lembaga
     * akan menggagalkan seluruh query skema yang menunjuk padanya —
     * atau, bila basis datanya tidak menegakkan kunci asing, meninggalkan
     * skema yang menunjuk ke baris yang sudah tiada.
     */
    #[Test]
    public function lembaga_yang_masih_dipakai_tidak_dapat_dihapus(): void
    {
        $body = CertificationBody::factory()->create();
        TrainingScheme::factory()->create(['certification_body_id' => $body->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.certification-bodies.destroy', $body->id))
            ->assertSessionHasErrors([
                'delete' => 'Lembaga ini masih dipakai skema pelatihan. Pindahkan skemanya terlebih dahulu.',
            ]);

        $this->assertDatabaseHas('certification_bodies', ['id' => $body->id]);
    }

    /**
     * Keempat lembaga lama harus terbawa migrasi dengan slug yang persis
     * sama. Halaman daftar skema publik menyaring lewat `?lembaga=bnsp`,
     * dan alamat itu sudah terindeks mesin pencari.
     */
    #[Test]
    public function empat_lembaga_bawaan_terbawa_dari_enum_lama(): void
    {
        $this->assertSame(
            ['bnsp', 'kemnaker', 'migas', 'internal'],
            CertificationBody::query()->orderBy('sort_order')->pluck('slug')->all(),
        );
    }
}
