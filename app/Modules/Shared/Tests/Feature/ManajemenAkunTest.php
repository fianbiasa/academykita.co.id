<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Tests\Feature;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Menghapus akun dan menyetel ulang kata sandinya.
 *
 * Keduanya tindakan Owner atas akun ORANG LAIN, sehingga yang dijaga di
 * sini bukan validasi melainkan batas kewenangan: akun yang tidak boleh
 * hilang, dan sesi yang harus ikut putus.
 */
class ManajemenAkunTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    #[Test]
    public function owner_dapat_menghapus_akun_lain(): void
    {
        $owner = $this->owner();
        $target = User::factory()->create();

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $target))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($target);
    }

    /**
     * Penghapusannya lunak — dan itu disengaja.
     *
     * Pendaftaran, presensi, dan sertifikat menunjuk baris ini. Menghapus
     * permanen akan menghilangkan pemegang sertifikat dari halaman
     * verifikasi publik, padahal sertifikatnya sendiri tetap sah.
     */
    #[Test]
    public function barisnya_tidak_benar_benar_dibuang(): void
    {
        $owner = $this->owner();
        $target = User::factory()->create();

        $this->actingAs($owner)->delete(route('admin.users.destroy', $target));

        $this->assertDatabaseHas('users', ['id' => $target->id]);
        $this->assertNull(User::find($target->id));
    }

    /**
     * Pagar yang sebenarnya: akun terhapus harus berhenti dapat masuk.
     *
     * Bila tidak, "Hapus" hanya menyembunyikannya dari daftar sementara
     * pemiliknya tetap dapat membuka area kerja seperti biasa — dan
     * tidak ada yang menyadarinya karena akunnya memang sudah tidak
     * terlihat di halaman manajemen akun.
     */
    #[Test]
    public function akun_yang_dihapus_tidak_dapat_masuk_lagi(): void
    {
        $owner = $this->owner();
        $target = User::factory()->create(['password' => Hash::make('KataSandi#2026')]);

        $this->actingAs($owner)->delete(route('admin.users.destroy', $target));

        $this->assertFalse(
            auth()->attempt(['email' => $target->email, 'password' => 'KataSandi#2026']),
            'Akun yang sudah dihapus masih dapat masuk.',
        );
    }

    /**
     * Owner KEDUA sengaja dibuat lebih dulu.
     *
     * Tanpa itu, Owner yang menghapus dirinya sendiri kebetulan juga
     * Owner terakhir, sehingga tesnya tetap lulus meski pagar ini
     * dicabut — larangan yang diuji tertukar dengan larangan lain.
     */
    #[Test]
    public function owner_tidak_dapat_menghapus_akunnya_sendiri(): void
    {
        $this->owner();
        $owner = $this->owner();

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $owner))
            ->assertSessionHasErrors('hapus');

        $this->assertNotSoftDeleted($owner);
    }

    /**
     * Pagar yang sebenarnya dijaga: selalu tersisa Owner aktif.
     *
     * Tanpa Owner, tidak ada lagi yang dapat mengelola akun maupun
     * pengaturan sistem — termasuk memulihkan Owner yang terhapus. Staf
     * tidak dapat menambalnya: rute ini tertutup bagi mereka.
     */
    #[Test]
    public function owner_tunggal_tidak_dapat_menghilangkan_dirinya(): void
    {
        $owner = $this->owner();
        User::factory()->staff()->create();

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $owner))
            ->assertSessionHasErrors('hapus');

        $this->assertSame(
            1,
            User::where('role', 'owner')->where('is_active', true)->count(),
        );
    }

    #[Test]
    public function owner_kedua_boleh_dihapus_selama_masih_ada_owner_aktif(): void
    {
        $owner = $this->owner();
        $ownerLain = $this->owner();

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $ownerLain))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($ownerLain);
    }

    #[Test]
    public function staf_tidak_boleh_menghapus_akun(): void
    {
        $staf = User::factory()->staff()->create();
        $target = User::factory()->create();

        $this->actingAs($staf)
            ->delete(route('admin.users.destroy', $target))
            ->assertForbidden();

        $this->assertNotSoftDeleted($target);
    }

    #[Test]
    public function owner_dapat_menyetel_ulang_kata_sandi_akun_lain(): void
    {
        $owner = $this->owner();
        $target = User::factory()->create(['password' => Hash::make('KataSandiLama#2026')]);

        $this->actingAs($owner)
            ->put(route('admin.users.password', $target), [
                'password' => 'KataSandiBaru#2026',
                'password_confirmation' => 'KataSandiBaru#2026',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('KataSandiBaru#2026', $target->fresh()->password));
        $this->assertFalse(Hash::check('KataSandiLama#2026', $target->fresh()->password));
    }

    /**
     * Peramban yang sudah menyimpan centang "Ingat saya" membawa token
     * ini di kuki. Tanpa diputar, perangkat itu tetap masuk memakai
     * kata sandi lama — justru pada akun yang baru saja disetel ulang
     * karena diduga dipakai orang lain.
     */
    #[Test]
    public function token_ingat_saya_diputar_saat_kata_sandi_disetel_ulang(): void
    {
        $owner = $this->owner();
        $target = User::factory()->create(['remember_token' => 'token-lama-yang-masih-dipakai']);

        $this->actingAs($owner)->put(route('admin.users.password', $target), [
            'password' => 'KataSandiBaru#2026',
            'password_confirmation' => 'KataSandiBaru#2026',
        ]);

        $this->assertNotSame('token-lama-yang-masih-dipakai', $target->fresh()->remember_token);
    }

    #[Test]
    public function kata_sandi_baru_harus_diulang_dengan_benar(): void
    {
        $owner = $this->owner();
        $target = User::factory()->create(['password' => Hash::make('KataSandiLama#2026')]);

        $this->actingAs($owner)
            ->put(route('admin.users.password', $target), [
                'password' => 'KataSandiBaru#2026',
                'password_confirmation' => 'SalahKetik#2026',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('KataSandiLama#2026', $target->fresh()->password));
    }

    #[Test]
    public function staf_tidak_boleh_menyetel_ulang_kata_sandi(): void
    {
        $staf = User::factory()->staff()->create();
        $target = User::factory()->create(['password' => Hash::make('KataSandiLama#2026')]);

        $this->actingAs($staf)
            ->put(route('admin.users.password', $target), [
                'password' => 'KataSandiBaru#2026',
                'password_confirmation' => 'KataSandiBaru#2026',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('KataSandiLama#2026', $target->fresh()->password));
    }

    /**
     * Gejala yang benar-benar terjadi di produksi.
     *
     * Penghapusan lunak membuat baris pendaftarannya tetap ada, tetapi
     * Eloquent menerapkan global scope SoftDeletes pada relasinya juga —
     * sehingga `$e->participant` mengembalikan null dan baris yang
     * membaca `->name` melempar galat. Yang mati bukan satu baris,
     * melainkan SELURUH halaman Pendaftaran.
     */
    #[Test]
    public function halaman_pendaftaran_tetap_terbuka_setelah_pesertanya_dihapus(): void
    {
        $owner = $this->owner();
        $pendaftaran = Enrollment::factory()->create();

        $this->actingAs($owner)
            ->delete(route('admin.users.destroy', $pendaftaran->user_id))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->get(route('admin.enrollments.index'))
            ->assertOk();
    }

    /**
     * Namanya harus tetap terbaca, bukan sekadar tidak galat.
     *
     * Pendaftaran adalah catatan tentang orang itu; mengganti namanya
     * dengan "akun dihapus" akan membuat staf kehilangan jejak siapa
     * yang sebenarnya mendaftar.
     */
    #[Test]
    public function nama_peserta_yang_dihapus_masih_terbaca_pada_pendaftarannya(): void
    {
        $owner = $this->owner();
        $pendaftaran = Enrollment::factory()->create();
        $nama = $pendaftaran->participant->name;

        $this->actingAs($owner)->delete(route('admin.users.destroy', $pendaftaran->user_id));

        $this->assertSame($nama, $pendaftaran->fresh()->participant?->name);
    }
}
