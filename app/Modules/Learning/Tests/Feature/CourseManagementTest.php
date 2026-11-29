<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Models\Course;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengelolaan kelas online oleh staf.
 */
class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Dasar-Dasar K3',
            'slug' => 'dasar-dasar-k3',
            'level' => 'dasar',
            'access_type' => CourseAccessType::EnrolledOnly->value,
            'requires_sequential' => '0',
            'is_published' => '1',
        ], $overrides);
    }

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    // --- Akses --------------------------------------------------------------

    #[Test]
    public function staf_dapat_membuka_daftar_kelas(): void
    {
        $this->actingAs($this->staff())->get('/admin/kelas')->assertOk();
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_pengelolaan_kelas(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get('/admin/kelas')
            ->assertForbidden();
    }

    // --- Pembuatan ----------------------------------------------------------

    #[Test]
    public function staf_dapat_membuat_kelas_dan_menautkannya_ke_skema(): void
    {
        $scheme = TrainingScheme::factory()->create();

        $this->actingAs($this->staff())
            ->post('/admin/kelas', $this->payload(['training_scheme_id' => $scheme->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $course = Course::firstOrFail();

        $this->assertSame('Dasar-Dasar K3', $course->title);
        $this->assertSame($scheme->id, $course->training_scheme_id);
        $this->assertTrue($course->is_published);
    }

    #[Test]
    public function kelas_boleh_berdiri_sendiri_tanpa_skema(): void
    {
        $this->actingAs($this->staff())
            ->post('/admin/kelas', $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertNull(Course::firstOrFail()->training_scheme_id);
    }

    #[Test]
    public function slug_kelas_wajib_unik(): void
    {
        Course::factory()->create(['slug' => 'dasar-dasar-k3']);

        $this->actingAs($this->staff())
            ->post('/admin/kelas', $this->payload())
            ->assertSessionHasErrors('slug');
    }

    /**
     * Kelas yang dapat dibeli tanpa harga akan tampil gratis di katalog
     * sekaligus menolak pembelian — tidak ada yang bisa dibayarkan.
     */
    #[Test]
    public function kelas_yang_dapat_dibeli_wajib_punya_harga(): void
    {
        $this->actingAs($this->staff())
            ->post('/admin/kelas', $this->payload([
                'access_type' => CourseAccessType::Purchasable->value,
            ]))
            ->assertSessionHasErrors('price');
    }

    /**
     * Harga yang tertinggal setelah tipe aksesnya diubah membuat katalog
     * menampilkan harga untuk kelas yang sebenarnya gratis.
     */
    #[Test]
    public function harga_dikosongkan_bila_tipe_aksesnya_bukan_dapat_dibeli(): void
    {
        $course = Course::factory()->create([
            'access_type' => CourseAccessType::Purchasable,
            'price' => 750_000,
        ]);

        $this->actingAs($this->staff())
            ->put("/admin/kelas/{$course->id}", $this->payload([
                'slug' => $course->slug,
                'access_type' => CourseAccessType::Free->value,
                'price' => 750_000,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull($course->fresh()?->price);
    }

    // --- Tanda boolean ------------------------------------------------------

    /**
     * Checkbox yang tidak dicentang kini mengirim "0" lewat kolom
     * tersembunyi. Tanpa itu kuncinya hilang dari pengiriman dan nilai
     * lama bertahan diam-diam — lihat FormBooleanGuardTest.
     */
    #[Test]
    public function mematikan_terbit_benar_benar_tersimpan(): void
    {
        $course = Course::factory()->create(['is_published' => true]);

        $this->actingAs($this->staff())
            ->put("/admin/kelas/{$course->id}", $this->payload([
                'slug' => $course->slug,
                'is_published' => '0',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertFalse($course->fresh()?->is_published);
    }

    // --- Pengarsipan --------------------------------------------------------

    #[Test]
    public function mengarsipkan_kelas_menyembunyikannya_tanpa_menghapus_datanya(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->staff())
            ->delete("/admin/kelas/{$course->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('courses', ['id' => $course->id]);
    }
}
