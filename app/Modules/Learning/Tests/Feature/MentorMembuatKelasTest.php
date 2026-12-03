<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Models\Course;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Mentor menyusun kelas onlinenya sendiri.
 *
 * Yang dijaga ada dua, dan keduanya gagal tanpa gejala.
 *
 * Pertama, mentor harus tetap berwenang atas kelas yang baru ia buat.
 * Kewenangan kuis ditelusuri lewat batch — kelas → skema → batch →
 * pengajarnya — dan penelusuran itu tidak akan pernah menemukan kelas
 * yang baru lahir, apalagi kelas mandiri tanpa skema. Tanpa penjagaan
 * itu, mentor membuat kelas lalu seketika tidak dapat menyentuhnya.
 *
 * Kedua, mentor tidak boleh menerbitkan kelas, menentukan harganya,
 * maupun mengubah tipe aksesnya. Ketiganya keputusan lembaga: yang
 * terbit tampil di etalase KITA, dan yang berharga menagih uang atas
 * nama KITA.
 */
class MentorMembuatKelasTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return [
            'title' => 'Kelas Buatan Mentor',
            'slug' => 'kelas-buatan-mentor',
            'level' => 'dasar',
            'access_type' => CourseAccessType::EnrolledOnly->value,
            ...$ganti,
        ];
    }

    /**
     * Isian PERSIS seperti yang dikirim formulir mentor.
     *
     * Tipe akses, harga, dan penerbitan tidak ikut — formulirnya memang
     * tidak menampilkan ketiganya kepada mentor. Tes lain di berkas ini
     * mengirimkan `access_type` sendiri, dan justru karena itu tidak
     * satu pun menangkap bahwa mentor sama sekali tidak dapat membuat
     * kelas: validasi mewajibkan kolom yang tidak pernah ia lihat.
     *
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isianFormulirMentor(array $ganti = []): array
    {
        $isian = $this->isian($ganti);

        unset($isian['access_type'], $isian['price'], $isian['is_published']);

        return $isian;
    }

    #[Test]
    public function mentor_dapat_membuat_kelas_lewat_isian_formulirnya_sendiri(): void
    {
        $mentor = User::factory()->mentor()->create();

        $this->actingAs($mentor)
            ->post(route('admin.courses.store'), $this->isianFormulirMentor())
            ->assertSessionHasNoErrors();

        $kelas = Course::where('slug', 'kelas-buatan-mentor')->firstOrFail();

        $this->assertSame($mentor->id, $kelas->created_by);
        $this->assertFalse($kelas->is_published);
        $this->assertSame(CourseAccessType::EnrolledOnly, $kelas->access_type);
    }

    #[Test]
    public function mentor_dapat_menyunting_kelasnya_lewat_isian_formulirnya_sendiri(): void
    {
        $mentor = User::factory()->mentor()->create();
        $kelas = Course::factory()->create([
            'created_by' => $mentor->id,
            'access_type' => CourseAccessType::EnrolledOnly,
        ]);

        $this->actingAs($mentor)
            ->put(route('admin.courses.update', $kelas), $this->isianFormulirMentor([
                'slug' => $kelas->slug,
                'title' => 'Judul Baru',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Judul Baru', $kelas->refresh()->title);
    }

    /**
     * Harga kelas berbayar tidak boleh hilang hanya karena mentor
     * menyunting judulnya.
     *
     * `access_type` dibuang dari permintaan mentor sebelum disimpan,
     * sehingga kelasnya tampak "bukan berbayar" bagi kode yang hanya
     * membaca permintaan itu — dan harganya ikut dinihilkan. Yang
     * terbaca sekarang adalah tipe akses kelas yang sudah tersimpan.
     */
    #[Test]
    public function harga_kelas_berbayar_bertahan_ketika_mentor_menyuntingnya(): void
    {
        $mentor = User::factory()->mentor()->create();
        $kelas = Course::factory()->create([
            'created_by' => $mentor->id,
            'access_type' => CourseAccessType::Purchasable,
            'price' => 2_000_000,
        ]);

        $this->actingAs($mentor)
            ->put(route('admin.courses.update', $kelas), $this->isianFormulirMentor([
                'slug' => $kelas->slug,
                'title' => 'Judul Baru',
            ]))
            ->assertSessionHasNoErrors();

        $kelas->refresh();

        $this->assertSame('Judul Baru', $kelas->title);
        $this->assertSame(2_000_000, (int) $kelas->price);
        $this->assertSame(CourseAccessType::Purchasable, $kelas->access_type);
    }

    /**
     * Kelonggaran untuk mentor tidak boleh menular ke Owner dan Staf:
     * merekalah yang benar-benar memilih tipe akses, dan kelas tanpa
     * pilihan itu tidak boleh lahir dari layar mereka.
     */
    #[Test]
    public function owner_tetap_wajib_memilih_tipe_akses(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.courses.store'), $this->isianFormulirMentor())
            ->assertSessionHasErrors('access_type');
    }

    #[Test]
    public function mentor_dapat_membuat_kelas_dan_tercatat_sebagai_pembuatnya(): void
    {
        $mentor = User::factory()->mentor()->create();

        $this->actingAs($mentor)
            ->post(route('admin.courses.store'), $this->isian())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('courses', [
            'slug' => 'kelas-buatan-mentor',
            'created_by' => $mentor->id,
        ]);
    }

    #[Test]
    public function kelas_buatan_mentor_tersimpan_sebagai_draf(): void
    {
        $mentor = User::factory()->mentor()->create();

        $this->actingAs($mentor)->post(route('admin.courses.store'), $this->isian([
            'is_published' => '1',
            'access_type' => CourseAccessType::Purchasable->value,
            'price' => 2_000_000,
        ]));

        $kelas = Course::where('slug', 'kelas-buatan-mentor')->firstOrFail();

        $this->assertFalse($kelas->is_published);
        $this->assertNull($kelas->price);
        $this->assertSame(CourseAccessType::EnrolledOnly, $kelas->access_type);
    }

    #[Test]
    public function mentor_tidak_dapat_menerbitkan_kelasnya_sendiri_lewat_penyuntingan(): void
    {
        $mentor = User::factory()->mentor()->create();
        $kelas = Course::factory()->create([
            'created_by' => $mentor->id,
            'is_published' => false,
        ]);

        $this->actingAs($mentor)->put(route('admin.courses.update', $kelas), $this->isian([
            'slug' => $kelas->slug,
            'is_published' => '1',
        ]));

        $this->assertFalse($kelas->fresh()?->is_published);
    }

    #[Test]
    public function mentor_tidak_dapat_menyentuh_kelas_buatan_orang_lain(): void
    {
        $mentor = User::factory()->mentor()->create();
        $kelas = Course::factory()->create([
            'created_by' => User::factory()->owner()->create()->id,
        ]);

        $this->actingAs($mentor)->get(route('admin.courses.edit', $kelas))->assertForbidden();
        $this->actingAs($mentor)
            ->put(route('admin.courses.update', $kelas), $this->isian(['slug' => $kelas->slug]))
            ->assertForbidden();
        $this->actingAs($mentor)->get(route('admin.courses.builder', $kelas))->assertForbidden();
    }

    /**
     * Inilah jebakan terbesarnya: tanpa `created_by` ikut dibaca,
     * mentor membuat kelas lalu seketika kehilangan hak menyusun
     * kuisnya — dan tidak ada pesan apa pun yang menjelaskan.
     */
    #[Test]
    public function mentor_dapat_menyusun_kuis_pada_kelas_yang_baru_ia_buat(): void
    {
        $mentor = User::factory()->mentor()->create();

        $this->actingAs($mentor)->post(route('admin.courses.store'), $this->isian());

        $kelas = Course::where('slug', 'kelas-buatan-mentor')->firstOrFail();

        $this->actingAs($mentor)
            ->post(route('mentor.quizzes.store'), [
                'course_id' => $kelas->id,
                'title' => 'Latihan Bab 1',
                'type' => 'quiz',
                'passing_score' => 70,
                'max_attempts' => 3,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quizzes', ['course_id' => $kelas->id]);
    }

    #[Test]
    public function owner_tetap_dapat_menerbitkan_dan_memberi_harga(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.courses.store'), $this->isian([
                'is_published' => '1',
                'access_type' => CourseAccessType::Purchasable->value,
                'price' => 2_000_000,
            ]))
            ->assertSessionHasNoErrors();

        $kelas = Course::where('slug', 'kelas-buatan-mentor')->firstOrFail();

        $this->assertTrue($kelas->is_published);
        $this->assertSame('2000000.00', $kelas->price);
    }

    #[Test]
    public function peserta_tetap_tidak_dapat_membuat_kelas(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->post(route('admin.courses.store'), $this->isian())
            ->assertForbidden();

        $this->assertDatabaseCount('courses', 0);
    }
}
