<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendKirimEmail;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Siapa boleh membuka apa.
 *
 * Dua pagar berbeda: area admin dijaga peran, area afiliat dijaga ADANYA
 * profil afiliat. Yang kedua sengaja bukan peran — satu akun dapat
 * sekaligus menjadi peserta dan afiliat.
 */
class AffiliateAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function tamu_dialihkan_dari_area_afiliat(): void
    {
        $this->get(route('affiliate.dashboard'))->assertRedirect(route('login'));
    }

    #[Test]
    public function pengguna_tanpa_profil_afiliat_ditolak(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('affiliate.dashboard'))
            ->assertForbidden();
    }

    #[Test]
    public function pemilik_profil_afiliat_dapat_membuka_halamannya(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk();
    }

    /**
     * Afiliat yang ditangguhkan tetap boleh masuk: ia harus dapat melihat
     * komisi lamanya dan mencairkan uang yang sudah menjadi haknya.
     * Penangguhan menghentikan rujukan baru, bukan menyita saldo.
     */
    #[Test]
    public function afiliat_tertangguh_tetap_dapat_membuka_halamannya(): void
    {
        $affiliate = Affiliate::factory()->suspended()->create();

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk();
    }

    /**
     * Afiliasi adalah profil, bukan peran kelima. Seorang mentor yang juga
     * merujuk tidak boleh kehilangan apa pun.
     */
    #[Test]
    public function mentor_yang_juga_afiliat_tetap_memegang_kedua_aksesnya(): void
    {
        $mentor = User::factory()->mentor()->create();
        Affiliate::factory()->create(['user_id' => $mentor->id]);

        $this->actingAs($mentor)->get(route('affiliate.dashboard'))->assertOk();
        $this->actingAs($mentor)->get(route('mentor.batches.index'))->assertOk();
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_pengelolaan_afiliasi(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.affiliates.index'))
            ->assertForbidden();
    }

    #[Test]
    public function staf_dapat_membuka_pengelolaan_afiliasi(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.affiliates.index'))
            ->assertOk();
    }

    /**
     * Tarif komisi keputusan komersial, bukan administrasi harian.
     * Staf yang mengisinya ditolak terang-terangan, bukan diam-diam
     * diabaikan — kalau diabaikan, staf mengira tarifnya sudah tersimpan.
     */
    #[Test]
    public function staf_tidak_dapat_menetapkan_tarif_komisi(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.affiliates.update', $affiliate->id), [
                'name' => 'Nama Baru',
                'email' => $affiliate->user->email,
                'code' => $affiliate->code,
                'status' => 'active',
                'commission_rate' => 50,
            ])
            ->assertSessionHasErrors([
                'commission_rate' => 'Hanya Owner yang dapat menetapkan tarif komisi.',
            ]);

        $this->assertNull($affiliate->refresh()->commission_rate);
    }

    #[Test]
    public function owner_dapat_menetapkan_tarif_komisi(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.affiliates.update', $affiliate->id), [
                'name' => $affiliate->user->name,
                'email' => $affiliate->user->email,
                'code' => $affiliate->code,
                'status' => 'active',
                'commission_rate' => 17.5,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('17.50', $affiliate->refresh()->commission_rate);
    }

    /**
     * Rekening diisi afiliat sendiri. Staf yang mengetikkan nomor rekening
     * orang lain adalah jalan tercepat menuju transfer ke rekening salah.
     */
    #[Test]
    public function staf_tidak_dapat_mengubah_rekening_afiliat(): void
    {
        $affiliate = Affiliate::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->assertFalse($staff->can('updateBankDetails', $affiliate));
        $this->assertTrue($affiliate->user->can('updateBankDetails', $affiliate));
    }

    #[Test]
    public function afiliat_dapat_menyimpan_rekeningnya(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->actingAs($affiliate->user)
            ->put(route('affiliate.bank.update'), [
                'bank_name' => 'Bank Central Asia',
                'bank_account_number' => '1234567890',
                'bank_account_holder' => 'Budi Mitra',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('1234567890', $affiliate->refresh()->bank_account_number);
    }

    #[Test]
    public function nomor_rekening_harus_angka(): void
    {
        $affiliate = Affiliate::factory()->create();

        $this->actingAs($affiliate->user)
            ->put(route('affiliate.bank.update'), [
                'bank_name' => 'Bank Central Asia',
                'bank_account_number' => 'BCA-123',
                'bank_account_holder' => 'Budi Mitra',
            ])
            ->assertSessionHasErrors([
                'bank_account_number' => 'Nomor rekening hanya boleh berisi angka.',
            ]);
    }

    /**
     * Akun yang SUDAH ADA cukup ditempeli profil afiliat.
     *
     * Inilah inti rancangannya: afiliasi adalah profil, bukan peran
     * kelima. Peserta yang sudah pernah ikut pelatihan, mentor, atau
     * siapa pun yang sudah terdaftar tidak boleh dipaksa membuat akun
     * kedua hanya untuk menjadi afiliat.
     */
    #[Test]
    public function akun_yang_sudah_ada_dapat_dijadikan_afiliat(): void
    {
        Queue::fake();

        $peserta = User::factory()->participant()->create([
            'name' => 'Rei ian Brascho',
            'email' => 'rei@contoh.test',
            'phone' => '085836254254',
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.affiliates.store'), [
                'name' => 'Rei ian Brascho',
                'email' => 'rei@contoh.test',
                'code' => 'REIBRASCHO',
                'status' => 'active',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('affiliates', [
            'user_id' => $peserta->id,
            'code' => 'REIBRASCHO',
        ]);
    }

    /**
     * Akun yang sudah ada tidak boleh menerima email "atur ulang kata
     * sandi" yang datang tiba-tiba — orangnya sudah punya kata sandi, dan
     * email semacam itu hanya terbaca sebagai percobaan pembajakan.
     */
    #[Test]
    public function menempelkan_profil_tidak_mengirim_tautan_kata_sandi(): void
    {
        Queue::fake();

        User::factory()->participant()->create(['email' => 'rei@contoh.test']);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.affiliates.store'), [
                'name' => 'Nama Lain',
                'email' => 'rei@contoh.test',
                'code' => 'REIBRASCHO',
                'status' => 'active',
            ])
            ->assertSessionHasNoErrors();

        Queue::assertNothingPushed();
    }

    /**
     * Satu akun hanya boleh punya satu profil afiliat, dan pesannya harus
     * menunjukkan jalan keluarnya. "Email sudah digunakan" membuat staf
     * mengira harus memakai alamat lain — padahal yang benar adalah
     * membuka afiliat yang sudah ada.
     */
    #[Test]
    public function akun_yang_sudah_jadi_afiliat_ditolak_dengan_pesan_yang_jelas(): void
    {
        $affiliate = Affiliate::factory()->create();
        $affiliate->user->update(['name' => 'Budi Mitra']);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.affiliates.store'), [
                'name' => 'Budi Mitra',
                'email' => $affiliate->user->email,
                'code' => 'KODEBARU',
                'status' => 'active',
            ])
            ->assertSessionHasErrors([
                'email' => 'Akun Budi Mitra sudah terdaftar sebagai afiliat. Buka datanya dari daftar afiliasi.',
            ]);

        $this->assertDatabaseCount('affiliates', 1);
    }

    /**
     * Membuat afiliat dengan email yang belum dikenal berarti membuat akun
     * yang bisa masuk. Kata sandinya tidak pernah diketik staf — afiliat
     * menetapkannya sendiri lewat tautan yang dikirim ke emailnya.
     */
    #[Test]
    public function email_baru_membuat_akun_dan_mengirim_tautan_kata_sandi(): void
    {
        Queue::fake();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.affiliates.store'), [
                'name' => 'Sari Mitra',
                'email' => 'sari@mitra.test',
                'code' => 'KITASARI',
                'status' => 'active',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'sari@mitra.test']);
        $this->assertDatabaseHas('affiliates', ['code' => 'KITASARI']);

        Queue::assertPushed(
            SendKirimEmail::class,
        );
    }
}
