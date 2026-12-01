<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Email dibebaskan saat akun dihapus.
 *
 * Baris yang di-soft delete tetap menempati indeks unik `users.email`.
 * Tanpa anonimisasi, seseorang yang menghapus akunnya tidak pernah bisa
 * mendaftar lagi dengan alamat yang sama.
 */
class AnonimisasiEmailTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function email_asli_tidak_lagi_tersimpan_setelah_akun_dihapus(): void
    {
        $user = User::factory()->participant()->create(['email' => 'budi@contoh.test']);

        $user->delete();

        $this->assertDatabaseMissing('users', ['email' => 'budi@contoh.test']);

        $baris = User::withTrashed()->findOrFail($user->id);

        $this->assertStringEndsWith('@dihapus.invalid', $baris->email);
        $this->assertStringContainsString('dihapus-'.$user->id.'-', $baris->email);
        $this->assertNull($baris->email_verified_at);
        $this->assertNotNull($baris->deleted_at);
    }

    /**
     * Inilah inti perubahannya. Sebelum ini, pendaftaran dengan alamat yang
     * sama ditolak oleh baris yang bahkan tidak terlihat lagi oleh orangnya.
     */
    #[Test]
    public function alamat_yang_sama_dapat_dipakai_mendaftar_lagi(): void
    {
        User::factory()->participant()->create(['email' => 'budi@contoh.test'])->delete();

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
            'phone' => '081234567890',
            'city' => 'Yogyakarta',
            'address' => 'Jl. Contoh No. 1',
            'password' => 'KataSandi#2026',
            'password_confirmation' => 'KataSandi#2026',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'budi@contoh.test',
            'deleted_at' => null,
        ]);
    }

    /**
     * Dua akun berbeda yang dihapus tidak boleh bertabrakan di indeks unik
     * yang sama — justru itu yang hendak dihindari.
     */
    #[Test]
    public function dua_akun_yang_dihapus_tidak_bertabrakan(): void
    {
        $satu = User::factory()->participant()->create();
        $dua = User::factory()->participant()->create();

        $satu->delete();
        $dua->delete();

        $this->assertNotSame(
            User::withTrashed()->find($satu->id)?->email,
            User::withTrashed()->find($dua->id)?->email,
        );
    }

    /**
     * Penghapusan permanen tidak perlu dianonimkan: barisnya memang hilang
     * beserta indeksnya. Menuliskan email pengganti lebih dulu hanya
     * menambah satu query tanpa guna.
     */
    #[Test]
    public function penghapusan_permanen_tidak_menyisakan_baris(): void
    {
        $user = User::factory()->participant()->create(['email' => 'rina@contoh.test']);

        $user->forceDelete();

        $this->assertSame(0, User::withTrashed()->where('id', $user->id)->count());
    }

    /**
     * Penghapusan lewat halaman pengaturan — jalan yang benar-benar dipakai
     * peserta — ikut terlindungi.
     */
    #[Test]
    public function penghapusan_dari_halaman_pengaturan_ikut_menganonimkan(): void
    {
        $user = User::factory()->participant()->create([
            'email' => 'sari@contoh.test',
            'password' => Hash::make('KataSandi#2026'),
        ]);

        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'KataSandi#2026'])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('users', ['email' => 'sari@contoh.test']);
    }
}
