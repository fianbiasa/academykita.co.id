<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Corporate\Models\Company;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pendataan perusahaan klien.
 *
 * Controller-nya tinggal di composition root karena memadukan Corporate dan
 * Enrollment, sehingga tesnya pun di sini.
 */
class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'PT Sumber Energi Nusantara',
            'city' => 'Balikpapan',
            'pic_name' => 'Budi Santoso',
            'is_partner' => false,
        ], $overrides);
    }

    // --- Otorisasi --------------------------------------------------------

    #[Test]
    public function staf_dapat_membuka_daftar_perusahaan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.companies.index'))
            ->assertOk();
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_daftar_perusahaan(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.companies.index'))
            ->assertForbidden();
    }

    #[Test]
    public function mentor_tidak_dapat_menambah_perusahaan(): void
    {
        $this->actingAs(User::factory()->mentor()->create())
            ->post(route('admin.companies.store'), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Company::count());
    }

    // --- Pembuatan --------------------------------------------------------

    #[Test]
    public function staf_dapat_menambah_perusahaan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.companies.store'), $this->payload())
            ->assertRedirect();

        $this->assertSame('PT Sumber Energi Nusantara', Company::sole()->name);
    }

    /**
     * Staf tidak perlu memikirkan slug; nilai itu urusan sistem.
     */
    #[Test]
    public function slug_dibuat_otomatis_dari_nama(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.companies.store'), $this->payload());

        $this->assertSame('pt-sumber-energi-nusantara', Company::sole()->slug);
    }

    #[Test]
    public function nama_yang_sama_menghasilkan_slug_yang_tetap_unik(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('admin.companies.store'), $this->payload());
        $this->actingAs($staff)->post(route('admin.companies.store'), $this->payload());

        $slugs = Company::orderBy('id')->pluck('slug')->all();

        $this->assertSame(['pt-sumber-energi-nusantara', 'pt-sumber-energi-nusantara-2'], $slugs);
    }

    #[Test]
    public function nama_perusahaan_wajib_diisi(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.companies.store'), $this->payload(['name' => '']))
            ->assertSessionHasErrors('name');
    }

    #[Test]
    public function email_pic_yang_tidak_sah_ditolak(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.companies.store'), $this->payload(['pic_email' => 'bukan-email']))
            ->assertSessionHasErrors('pic_email');
    }

    // --- Perubahan --------------------------------------------------------

    #[Test]
    public function staf_dapat_memperbarui_data_perusahaan(): void
    {
        $company = Company::factory()->create(['name' => 'PT Lama', 'city' => 'Jakarta']);

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.companies.update', $company->id), $this->payload([
                'name' => 'PT Baru',
                'slug' => $company->slug,
                'city' => 'Surabaya',
            ]))
            ->assertRedirect();

        $company->refresh();

        $this->assertSame('PT Baru', $company->name);
        $this->assertSame('Surabaya', $company->city);
    }

    #[Test]
    public function slug_tetap_boleh_sama_saat_memperbarui_perusahaan_itu_sendiri(): void
    {
        $company = Company::factory()->create(['slug' => 'pt-tetap']);

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.companies.update', $company->id), $this->payload(['slug' => 'pt-tetap']))
            ->assertSessionHasNoErrors();
    }

    // --- Penghapusan ------------------------------------------------------

    #[Test]
    public function perusahaan_tanpa_tautan_dapat_dihapus(): void
    {
        $company = Company::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.companies.destroy', $company->id))
            ->assertRedirect();

        $this->assertSame(0, Company::count());
    }

    /**
     * Kunci asingnya nullOnDelete, jadi basis data tidak akan menolak.
     * Tanpa penjagaan di controller, pendaftarannya diam-diam kehilangan
     * tautan perusahaan dan jejak penagihan in-house ikut lenyap.
     */
    #[Test]
    public function perusahaan_yang_masih_menaungi_pendaftaran_tidak_dapat_dihapus(): void
    {
        $company = Company::factory()->create();
        $enrollment = Enrollment::factory()->create(['company_id' => $company->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.companies.destroy', $company->id))
            ->assertSessionHasErrors('delete');

        $this->assertSame(1, Company::count());
        $this->assertSame($company->id, $enrollment->fresh()?->company_id);
    }

    #[Test]
    public function perusahaan_yang_masih_punya_permintaan_korporat_tidak_dapat_dihapus(): void
    {
        $company = Company::factory()->create();
        CorporateInquiry::factory()->create(['company_id' => $company->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.companies.destroy', $company->id))
            ->assertSessionHasErrors('delete');

        $this->assertSame(1, Company::count());
    }

    // --- Pencarian --------------------------------------------------------

    #[Test]
    public function pencarian_menyaring_berdasarkan_nama_kota_dan_pic(): void
    {
        Company::factory()->create(['name' => 'PT Alfa', 'city' => 'Medan', 'pic_name' => 'Siti']);
        Company::factory()->create(['name' => 'PT Beta', 'city' => 'Bandung', 'pic_name' => 'Joko']);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.companies.index', ['cari' => 'Bandung']))
            ->assertInertia(fn ($page) => $page
                ->has('companies', 1)
                ->where('companies.0.name', 'PT Beta'));
    }

    #[Test]
    public function jumlah_peserta_per_perusahaan_ditampilkan(): void
    {
        $company = Company::factory()->create();
        Enrollment::factory()->count(3)->create(['company_id' => $company->id]);
        Enrollment::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.companies.index'))
            ->assertInertia(fn ($page) => $page
                ->has('companies', 1)
                ->where('companies.0.enrollmentsCount', 3));
    }
}
