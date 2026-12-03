<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Tests\Feature;

use App\Modules\Event\Models\Event;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Isian awal formulir pendaftaran acara.
 *
 * Peserta yang sudah masuk tidak perlu mengetik ulang nama, email,
 * nomor WhatsApp, instansi, dan jabatannya — semuanya sudah ada pada
 * akun dan profilnya.
 *
 * Yang dijaga ketat di sini adalah batasnya: isian itu hanya NILAI
 * AWAL. Formulirnya tetap bebas diubah, dan yang tersimpan tetap apa
 * yang dikirim formulir — bukan apa yang ada di profil.
 */
class IsianAwalPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function event(): Event
    {
        return Event::factory()->free()->create();
    }

    #[Test]
    public function tamu_tidak_menerima_isian_awal_apa_pun(): void
    {
        $this->get(route('events.show', $this->event()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('pendaftar', null));
    }

    #[Test]
    public function peserta_yang_masuk_menerima_data_akun_dan_profilnya(): void
    {
        $user = User::factory()->participant()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.id',
            'phone' => '081234567890',
        ]);

        $user->participantProfile()->updateOrCreate([], [
            'company_name' => 'PT Maju Bersama',
            'job_title' => 'Supervisor K3',
        ]);

        $this->actingAs($user)
            ->get(route('events.show', $this->event()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pendaftar.name', 'Budi Santoso')
                ->where('pendaftar.email', 'budi@contoh.id')
                /*
                 * Nomor tersimpan dalam bentuk baku `628…`, apa pun
                 * bentuk yang diketik — lihat mutator phone pada
                 * Shared\Models\User. Nomornya sama; satu bentuk itulah
                 * yang membuat login WhatsApp dapat menemukannya.
                 */
                ->where('pendaftar.phone', '6281234567890')
                ->where('pendaftar.company_name', 'PT Maju Bersama')
                ->where('pendaftar.job_title', 'Supervisor K3'));
    }

    /**
     * Akun tanpa profil peserta — misalnya staf atau mentor yang ikut
     * mendaftar acara gratis — tetap mendapat nama dan emailnya, dan
     * sisanya kosong alih-alih menggagalkan halaman.
     */
    #[Test]
    public function akun_tanpa_profil_peserta_tetap_mendapat_nama_dan_email(): void
    {
        $user = User::factory()->staff()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@contoh.id',
            'phone' => null,
        ]);

        $this->actingAs($user)
            ->get(route('events.show', $this->event()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pendaftar.name', 'Siti Aminah')
                ->where('pendaftar.email', 'siti@contoh.id')
                ->where('pendaftar.phone', '')
                ->where('pendaftar.company_name', '')
                ->where('pendaftar.job_title', ''));
    }

    /**
     * Jabatan di profil peserta diisi sendiri oleh yang bersangkutan,
     * sedangkan kolom pada akun diisi staf. Yang pertama menang.
     */
    #[Test]
    public function jabatan_dari_profil_mengalahkan_jabatan_pada_akun(): void
    {
        $user = User::factory()->participant()->create(['job_title' => 'Operator']);

        $user->participantProfile()->updateOrCreate([], ['job_title' => 'Ahli K3 Muda']);

        $this->actingAs($user)
            ->get(route('events.show', $this->event()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('pendaftar.job_title', 'Ahli K3 Muda'));
    }

    #[Test]
    public function jabatan_pada_akun_dipakai_ketika_profil_tidak_mengisinya(): void
    {
        $user = User::factory()->participant()->create(['job_title' => 'Operator']);

        $user->participantProfile()->updateOrCreate([], ['job_title' => null]);

        $this->actingAs($user)
            ->get(route('events.show', $this->event()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('pendaftar.job_title', 'Operator'));
    }

    /**
     * Pagar yang sebenarnya: isian awal tidak boleh menjadi isian
     * terkunci. Seseorang berhak mendaftar memakai email kantor yang
     * berbeda dari email akunnya, dan yang tersimpan harus email yang
     * ia ketik — bukan email profilnya.
     */
    #[Test]
    public function data_yang_diketik_ulang_mengalahkan_isian_awal(): void
    {
        $user = User::factory()->participant()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.id',
        ]);

        $event = $this->event();

        $this->actingAs($user)
            ->post(route('events.register', $event), [
                'name' => 'Budi Santoso',
                'email' => 'budi@kantor.co.id',
                'phone' => '089900112233',
                'company_name' => 'PT Lain',
                'job_title' => 'Manajer',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'email' => 'budi@kantor.co.id',
            'company_name' => 'PT Lain',
        ]);
    }
}
