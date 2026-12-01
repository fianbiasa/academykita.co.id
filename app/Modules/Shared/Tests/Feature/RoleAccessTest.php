<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Tests\Feature;

use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{UserRole, string}>
     */
    public static function roleAreas(): array
    {
        return [
            'owner ke admin' => [UserRole::Owner, '/admin'],
            'staff ke admin' => [UserRole::Staff, '/admin'],
            'mentor ke mentor' => [UserRole::Mentor, '/mentor'],
            'peserta ke peserta' => [UserRole::Participant, '/peserta'],
        ];
    }

    #[Test]
    #[DataProvider('roleAreas')]
    public function peran_dapat_membuka_areanya_sendiri(UserRole $role, string $area): void
    {
        /*
         * Peserta dibangun lewat state `participant()` yang membawa
         * nomor WhatsApp, kota, dan alamat. Tanpa ketiganya ia dialihkan
         * ke halaman pengisian kontak — dan tes ini akan memeriksa
         * pengalihan itu, bukan hak aksesnya.
         */
        $user = $role === UserRole::Participant
            ? User::factory()->participant()->create()
            : User::factory()->role($role)->create();

        $this->actingAs($user)->get($area)->assertOk();
    }

    /**
     * @return array<string, array{UserRole, list<string>}>
     */
    public static function forbiddenAreas(): array
    {
        return [
            'mentor tidak boleh ke admin & peserta' => [UserRole::Mentor, ['/admin', '/peserta']],
            'peserta tidak boleh ke admin & mentor' => [UserRole::Participant, ['/admin', '/mentor']],
            'staff tidak boleh ke mentor & peserta' => [UserRole::Staff, ['/mentor', '/peserta']],
            'owner tidak boleh ke mentor & peserta' => [UserRole::Owner, ['/mentor', '/peserta']],
        ];
    }

    /**
     * @param  list<string>  $areas
     */
    #[Test]
    #[DataProvider('forbiddenAreas')]
    public function peran_ditolak_di_area_yang_bukan_miliknya(UserRole $role, array $areas): void
    {
        $user = User::factory()->role($role)->create();

        foreach ($areas as $area) {
            $this->actingAs($user)->get($area)->assertForbidden();
        }
    }

    #[Test]
    public function tamu_tidak_dapat_membuka_area_mana_pun(): void
    {
        foreach (['/admin', '/mentor', '/peserta'] as $area) {
            $this->get($area)->assertRedirect('/login');
        }
    }

    #[Test]
    public function akun_nonaktif_ditolak_meski_perannya_benar(): void
    {
        $user = User::factory()->staff()->inactive()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    #[Test]
    public function dashboard_mengantar_tiap_peran_ke_areanya(): void
    {
        $expected = [
            [UserRole::Owner, route('admin.dashboard')],
            [UserRole::Staff, route('admin.dashboard')],
            [UserRole::Mentor, route('mentor.dashboard')],
            [UserRole::Participant, route('peserta.dashboard')],
        ];

        foreach ($expected as [$role, $destination]) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)->get('/dashboard')->assertRedirect($destination);
        }
    }

    #[Test]
    public function peserta_adalah_peran_bawaan_saat_registrasi(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'city' => 'Yogyakarta',
            'address' => 'Jl. Contoh No. 1',
            'password' => 'KataSandi#2026',
            'password_confirmation' => 'KataSandi#2026',
        ]);

        $this->assertSame(
            UserRole::Participant,
            User::where('email', 'budi@example.test')->sole()->role,
        );
    }
}
