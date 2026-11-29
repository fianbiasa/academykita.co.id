<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function owner_dapat_membuka_halaman_pengaturan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.settings.index'))
            ->assertOk();
    }

    #[Test]
    public function staf_tidak_dapat_membuka_pengaturan_sistem(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    #[Test]
    public function staf_tidak_dapat_menyimpan_pengaturan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.settings.update'), [
                'settings' => ['company.nib' => '000'],
            ])
            ->assertForbidden();

        $this->assertSame('14082600101990001', setting('company.nib'));
    }

    #[Test]
    public function owner_dapat_menyimpan_perubahan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.settings.update'), [
                'settings' => ['contact.email' => 'halo@academykita.co.id'],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('halo@academykita.co.id', setting('contact.email'));
    }

    #[Test]
    public function kunci_pengaturan_yang_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.settings.update'), [
                'settings' => ['sesuatu.yang.liar' => 'nilai'],
            ])
            ->assertSessionHasErrors('settings.sesuatu.yang.liar');
    }

    #[Test]
    public function cache_dibuang_setelah_pengaturan_berubah(): void
    {
        $store = app(SettingStore::class);

        $this->assertSame('14082600101990001', $store->get('company.nib'));

        $store->set('company.nib', '99999999999999999');

        $this->assertSame('99999999999999999', $store->get('company.nib'));
    }

    /**
     * Kunci yang belum pernah ada — pengaturan baru yang dipakai kode
     * sebelum penyemai menyertakannya — harus tetap dapat disimpan.
     * Kolom `type` tidak boleh kosong di basis data.
     */
    #[Test]
    public function pengaturan_yang_belum_pernah_ada_dapat_disimpan(): void
    {
        $store = app(SettingStore::class);

        $store->set('certificate.format_baru', 'KITA/{URUT}');

        $this->assertSame('KITA/{URUT}', $store->get('certificate.format_baru'));
        $this->assertDatabaseHas('settings', [
            'key' => 'certificate.format_baru',
            'group' => 'certificate',
            'type' => 'string',
        ]);
    }

    #[Test]
    public function data_legalitas_resmi_tersedia_setelah_seeding(): void
    {
        $this->assertSame('PT Kompetensi Indonesia Training Academy', setting('company.legal_name'));
        $this->assertSame('AHU-A112026.AH.01.30.TAHUN 2026', setting('company.ahu_number'));
        $this->assertSame('663201000013569', setting('payment.bank_account_number'));
        $this->assertCount(3, setting('contact.phones'));
    }
}
