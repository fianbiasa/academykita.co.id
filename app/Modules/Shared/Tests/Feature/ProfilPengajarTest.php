<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Tests\Feature;

use App\Modules\Shared\Models\MentorProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Profil pengajar yang diisi dari area kerja.
 *
 * Sebelum halaman ini ada, `mentor_profiles` tidak punya jalur tulis sama
 * sekali. Dua akibatnya sama-sama tanpa gejala: halaman /pengajar selalu
 * kosong, dan `is_assessor` tidak pernah dapat bernilai benar sehingga
 * tidak seorang pun dapat menetapkan hasil Kompeten.
 */
class ProfilPengajarTest extends TestCase
{
    use RefreshDatabase;

    private function pengajar(): User
    {
        return User::factory()->mentor()->create();
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return [
            'academic_title' => 'S.T',
            'headline' => 'Praktisi K3 Migas 12 tahun',
            'bio' => 'Riwayat singkat.',
            'expertise' => ['K3 Migas'],
            'certifications' => [],
            'is_assessor' => '0',
            'is_published' => '0',
            ...$ganti,
        ];
    }

    #[Test]
    public function owner_menyimpan_profil_pengajar_yang_belum_pernah_ada(): void
    {
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mentor_profiles', [
            'user_id' => $pengajar->id,
            'headline' => 'Praktisi K3 Migas 12 tahun',
        ]);
    }

    /**
     * Tanda asesor membuka hak menetapkan Kompeten — dasar terbitnya
     * sertifikat kompetensi. Lisensi tanpa nomornya tidak dapat diperiksa
     * siapa pun bila suatu saat dipersoalkan.
     */
    #[Test]
    public function tanda_asesor_menuntut_nomor_lisensinya(): void
    {
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'is_assessor' => '1',
            ]))
            ->assertSessionHasErrors('assessor_license_number');

        $this->assertDatabaseMissing('mentor_profiles', ['user_id' => $pengajar->id]);
    }

    /**
     * Mencabut tanda asesor ikut membuang nomornya.
     *
     * Nomor yang tertinggal pada profil yang tanda asesornya sudah dicabut
     * masih terbaca sebagai bukti lisensi oleh siapa pun yang membuka
     * barisnya, padahal haknya sudah tidak ada.
     */
    #[Test]
    public function mencabut_tanda_asesor_membuang_nomor_lisensinya(): void
    {
        $pengajar = $this->pengajar();
        MentorProfile::create([
            'user_id' => $pengajar->id,
            'headline' => 'Asesor',
            'is_assessor' => true,
            'assessor_license_number' => 'MET.000.001',
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'is_assessor' => '0',
                'assessor_license_number' => 'MET.000.001',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mentor_profiles', [
            'user_id' => $pengajar->id,
            'is_assessor' => false,
            'assessor_license_number' => null,
        ]);
    }

    /**
     * Kartu di /pengajar hanya memuat nama, gelar, dan headline. Tanpa
     * headline yang tampil adalah kartu setengah kosong.
     */
    #[Test]
    public function profil_tidak_dapat_diterbitkan_tanpa_headline(): void
    {
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'headline' => null,
                'is_published' => '1',
            ]))
            ->assertSessionHasErrors('headline');
    }

    #[Test]
    public function baris_kosong_tidak_ikut_tersimpan(): void
    {
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'expertise' => ['K3 Migas', '', '   ', 'Scaffolding'],
                'certifications' => [
                    ['name' => 'Asesor Kompetensi', 'issuer' => 'BNSP', 'number' => '123', 'year' => '2024'],
                    ['name' => '', 'issuer' => 'Tanpa nama', 'number' => '', 'year' => ''],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $profil = MentorProfile::where('user_id', $pengajar->id)->firstOrFail();

        $this->assertSame(['K3 Migas', 'Scaffolding'], $profil->expertise);
        $this->assertCount(1, (array) $profil->certifications);
        $this->assertSame('Asesor Kompetensi', ((array) $profil->certifications)[0]['name']);
        $this->assertSame(2024, ((array) $profil->certifications)[0]['year']);
    }

    /**
     * Menyunting biografi tidak berakibat apa pun; menyalakan tanda asesor
     * memberi seseorang hak menetapkan Kompeten. Hanya yang kedua yang
     * perlu dapat ditelusuri kelak.
     */
    #[Test]
    public function hanya_perubahan_tanda_asesor_yang_masuk_jejak_audit(): void
    {
        $pengajar = $this->pengajar();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put(route('admin.mentors.update', $pengajar), $this->isian())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('activity_logs', ['action' => 'mentor.assessor_granted']);

        $this->actingAs($owner)
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'is_assessor' => '1',
                'assessor_license_number' => 'MET.000.001',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'mentor.assessor_granted',
            'user_id' => $owner->id,
        ]);
    }

    #[Test]
    public function foto_pengajar_tersimpan_di_disk_publik(): void
    {
        Storage::fake('public');
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'foto' => UploadedFile::fake()->image('wajah.jpg', 600, 600),
            ]))
            ->assertSessionHasNoErrors();

        $pengajar->refresh();

        $this->assertNotNull($pengajar->avatar_path);
        Storage::disk('public')->assertExists($pengajar->avatar_path);
        $this->assertStringStartsWith('pengajar/foto/', $pengajar->avatar_path);
    }

    /**
     * Foto lama dibuang setiap kali yang baru masuk. Tanpa itu, disk
     * publik menumpuk berkas yang tidak dirujuk siapa pun dan tidak ada
     * yang pernah menghapusnya.
     */
    #[Test]
    public function mengganti_foto_membuang_berkas_yang_lama(): void
    {
        Storage::fake('public');
        $pengajar = $this->pengajar();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->put(route('admin.mentors.update', $pengajar), $this->isian([
            'foto' => UploadedFile::fake()->image('lama.jpg'),
        ]));

        $lama = $pengajar->refresh()->avatar_path;

        $this->actingAs($owner)->put(route('admin.mentors.update', $pengajar), $this->isian([
            'foto' => UploadedFile::fake()->image('baru.jpg'),
        ]));

        $baru = $pengajar->refresh()->avatar_path;

        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing((string) $lama);
        Storage::disk('public')->assertExists((string) $baru);
    }

    /**
     * Mencentang "hapus" sambil memilih berkas baru adalah maksud
     * mengganti.
     *
     * Yang dijaga: penghapusan tidak boleh ikut berjalan setelah
     * unggahan. Bila ikut, jalur yang dibacanya adalah foto yang baru
     * saja tersimpan — dan yang terhapus justru berkas itu.
     */
    #[Test]
    public function mengunggah_foto_baru_mengalahkan_centang_hapus(): void
    {
        Storage::fake('public');
        $pengajar = $this->pengajar();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->put(route('admin.mentors.update', $pengajar), $this->isian([
            'foto' => UploadedFile::fake()->image('lama.jpg'),
        ]));

        $this->actingAs($owner)->put(route('admin.mentors.update', $pengajar), $this->isian([
            'foto' => UploadedFile::fake()->image('baru.jpg'),
            'hapus_foto' => '1',
        ]));

        $pengajar->refresh();

        $this->assertNotNull($pengajar->avatar_path);
        Storage::disk('public')->assertExists($pengajar->avatar_path);
    }

    #[Test]
    public function centang_hapus_membuang_foto_beserta_berkasnya(): void
    {
        Storage::fake('public');
        $pengajar = $this->pengajar();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->put(route('admin.mentors.update', $pengajar), $this->isian([
            'foto' => UploadedFile::fake()->image('wajah.jpg'),
        ]));

        $jalur = (string) $pengajar->refresh()->avatar_path;

        $this->actingAs($owner)->put(route('admin.mentors.update', $pengajar), $this->isian([
            'hapus_foto' => '1',
        ]));

        $this->assertNull($pengajar->refresh()->avatar_path);
        Storage::disk('public')->assertMissing($jalur);
    }

    #[Test]
    public function berkas_yang_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian([
                'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('foto');

        $this->assertNull($pengajar->refresh()->avatar_path);
    }

    #[Test]
    public function staf_tidak_dapat_menyentuh_profil_pengajar(): void
    {
        $pengajar = $this->pengajar();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.mentors.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.mentors.update', $pengajar), $this->isian())
            ->assertForbidden();

        $this->assertDatabaseMissing('mentor_profiles', ['user_id' => $pengajar->id]);
    }

    /**
     * Akun berperan lain tidak punya profil pengajar. Tanpa penjagaan ini,
     * seorang peserta dapat diberi headline dan tanda asesor — dan tanda
     * itulah yang membuka hak menetapkan Kompeten.
     */
    #[Test]
    public function akun_yang_bukan_pengajar_tidak_dapat_diberi_profil(): void
    {
        $peserta = User::factory()->participant()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.mentors.update', $peserta), $this->isian([
                'is_assessor' => '1',
                'assessor_license_number' => 'MET.000.001',
            ]))
            ->assertNotFound();

        $this->assertDatabaseMissing('mentor_profiles', ['user_id' => $peserta->id]);
    }
}
