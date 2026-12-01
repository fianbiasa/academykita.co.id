<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Nomor WhatsApp, kota, dan alamat kini wajib.
 *
 * Ketiganya dipakai: nomor untuk pengingat sebelum pelatihan, kota dan
 * alamat untuk menerbitkan dan mengirim sertifikat. Sebelum ini
 * ketiganya baru ditanyakan entah kapan, dan akibatnya terlihat di
 * layar staf — pendaftar tanpa nomor yang bisa dihubungi.
 */
class DataKontakWajibTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * @return array<string, string>
     */
    private function formulir(array $ganti = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
            'phone' => '081234567890',
            'city' => 'Yogyakarta',
            'address' => 'Jl. Contoh No. 1',
            'password' => 'KataSandi#2026',
            'password_confirmation' => 'KataSandi#2026',
        ], $ganti);
    }

    #[Test]
    public function pendaftaran_menyimpan_kontak_lengkap(): void
    {
        $this->post('/register', $this->formulir())->assertRedirect();

        $user = User::where('email', 'budi@contoh.test')->firstOrFail();

        // Disimpan dalam bentuk baku, bukan apa adanya dari formulir.
        $this->assertSame('6281234567890', $user->phone);
        $this->assertSame('Yogyakarta', $user->participantProfile?->city);
        $this->assertSame('Jl. Contoh No. 1', $user->participantProfile?->address);
    }

    /**
     * @return list<array{string}>
     */
    public static function kolomWajib(): array
    {
        return [['phone'], ['city'], ['address']];
    }

    #[Test]
    #[DataProvider('kolomWajib')]
    public function pendaftaran_tanpa_salah_satu_kolom_ditolak(string $kolom): void
    {
        $this->post('/register', $this->formulir([$kolom => '']))
            ->assertSessionHasErrors($kolom);

        $this->assertDatabaseMissing('users', ['email' => 'budi@contoh.test']);
    }

    /**
     * Pagar yang sebenarnya: telepon rumah lolos pemeriksaan "berisi
     * angka" tetapi tidak akan pernah menerima WhatsApp.
     */
    #[Test]
    public function nomor_yang_bukan_seluler_ditolak(): void
    {
        $this->post('/register', $this->formulir(['phone' => '021-5551234']))
            ->assertSessionHasErrors('phone');
    }

    // --- Gerbang bagi akun lama ---------------------------------------

    private function pesertaLama(): User
    {
        // Sengaja bukan ->participant(): state itu kini menghasilkan
        // peserta yang sudah lengkap. Yang diuji di sini justru akun lama
        // yang dibuat sebelum ketiganya diwajibkan.
        return User::factory()->role(UserRole::Participant)->create(['phone' => null]);
    }

    #[Test]
    public function peserta_dengan_kontak_kosong_dialihkan_ke_halaman_pengisian(): void
    {
        $this->actingAs($this->pesertaLama())
            ->get(route('peserta.dashboard'))
            ->assertRedirect(route('peserta.kontak.edit'));
    }

    /**
     * Halaman pengisiannya sendiri harus lolos, kalau tidak
     * pengalihannya berputar tanpa henti.
     */
    #[Test]
    public function halaman_pengisian_tidak_mengalihkan_dirinya_sendiri(): void
    {
        $this->actingAs($this->pesertaLama())
            ->get(route('peserta.kontak.edit'))
            ->assertOk();
    }

    #[Test]
    public function setelah_diisi_peserta_tidak_dialihkan_lagi(): void
    {
        $user = $this->pesertaLama();

        $this->actingAs($user)
            ->put(route('peserta.kontak.update'), [
                'phone' => '081234567890',
                'city' => 'Bantul',
                'address' => 'Jl. Wonosari Km 6',
            ])
            ->assertRedirect(route('peserta.dashboard'));

        $this->assertSame('6281234567890', $user->refresh()->phone);

        $this->actingAs($user)
            ->get(route('peserta.dashboard'))
            ->assertOk();
    }

    /**
     * updateOrCreate, bukan update: peserta lama belum tentu punya baris
     * profil sama sekali. Tanpa itu nomornya masuk sementara kota dan
     * alamatnya hilang tanpa jejak.
     */
    #[Test]
    public function peserta_tanpa_baris_profil_tetap_tersimpan_utuh(): void
    {
        $user = $this->pesertaLama();
        $this->assertNull($user->participantProfile);

        $this->actingAs($user)->put(route('peserta.kontak.update'), [
            'phone' => '081234567890',
            'city' => 'Sleman',
            'address' => 'Jl. Kaliurang Km 10',
        ]);

        $this->assertSame('Sleman', $user->refresh()->participantProfile?->city);
    }

    /**
     * Owner, Staf, dan Mentor tidak pernah mendaftar pelatihan, sehingga
     * kota dan alamatnya tidak dipakai di mana pun.
     */
    #[Test]
    public function staf_tidak_ikut_dialihkan(): void
    {
        $this->actingAs(User::factory()->staff()->create(['phone' => null]))
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    #[Test]
    public function peserta_yang_kontaknya_sudah_lengkap_tidak_terganggu(): void
    {
        $user = User::factory()->participant()->create();

        $this->actingAs($user)->get(route('peserta.dashboard'))->assertOk();
    }
}
