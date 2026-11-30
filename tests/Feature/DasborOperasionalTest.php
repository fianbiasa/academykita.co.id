<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Dasbor operasional staf.
 *
 * Yang dijaga di sini bukan tata letaknya melainkan angkanya. Sebuah
 * dasbor yang menghitung salah lebih berbahaya daripada dasbor yang
 * kosong: staf mempercayainya dan berhenti memeriksa antreannya sendiri.
 */
class DasborOperasionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function staf(): User
    {
        return User::factory()->staff()->create();
    }

    #[Test]
    public function tamu_dialihkan_ke_halaman_masuk(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_dasbor_operasional(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    #[Test]
    public function staf_disapa_dengan_namanya(): void
    {
        $staf = User::factory()->staff()->create(['name' => 'Ade Nur Rohmad']);

        $this->actingAs($staf)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/dashboard')
                ->where('salam.nama', 'Ade Nur Rohmad'));
    }

    /**
     * Antrean hanya menghitung yang berstatus menunggu. Berkas yang
     * sudah disetujui atau ditolak tidak lagi menuntut tindakan siapa
     * pun, dan ikut menghitungnya membuat angkanya tidak pernah turun.
     */
    #[Test]
    public function antrean_hanya_menghitung_yang_masih_menunggu(): void
    {
        $enrollment = Enrollment::factory()->create();

        EnrollmentDocument::factory()->count(2)->for($enrollment)->create([
            'status' => ReviewStatus::Pending,
        ]);
        EnrollmentDocument::factory()->for($enrollment)->create([
            'status' => ReviewStatus::Approved,
        ]);

        $payment = Payment::factory()->create();
        PaymentProof::factory()->for($payment)->create(['status' => ReviewStatus::Pending]);
        PaymentProof::factory()->for($payment)->create(['status' => ReviewStatus::Rejected]);

        CorporateInquiry::factory()->create(['status' => 'new']);

        $this->actingAs($this->staf())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('antrean.documents', 2)
                ->where('antrean.proofs', 1)
                ->where('antrean.inquiries', 1)
                ->etc());
    }

    /**
     * Angka di kartu sapaan adalah jumlah seluruh antrean. Bila ia
     * dihitung sendiri alih-alih dijumlahkan, keduanya akan berselisih
     * di layar yang sama.
     */
    #[Test]
    public function total_antrean_adalah_jumlah_keempat_antreannya(): void
    {
        $enrollment = Enrollment::factory()->create();
        EnrollmentDocument::factory()->count(3)->for($enrollment)->create([
            'status' => ReviewStatus::Pending,
        ]);
        CorporateInquiry::factory()->count(2)->create(['status' => 'new']);

        $this->actingAs($this->staf())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('antrean.total', 5)
                ->etc());
    }

    /**
     * Deret grafik selalu sepanjang empat belas hari, termasuk hari yang
     * tidak punya pendaftaran sama sekali. Grafik yang melompati hari
     * kosong memadatkan sumbu waktunya dan membuat garisnya berbohong.
     */
    #[Test]
    public function deret_grafik_selalu_empat_belas_hari_termasuk_yang_kosong(): void
    {
        Enrollment::factory()->create(['created_at' => now()]);

        $this->actingAs($this->staf())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->count('pendaftaranHarian', 14)
                ->where('pendaftaranHarian.13.date', today()->toDateString())
                ->where('pendaftaranHarian.13.count', 1)
                ->where('pendaftaranHarian.0.count', 0)
                ->etc());
    }

    /**
     * Pendaftaran lama tidak boleh ikut terhitung di deret dua pekan.
     */
    #[Test]
    public function pendaftaran_di_luar_dua_pekan_tidak_masuk_grafik(): void
    {
        Enrollment::factory()->create(['created_at' => now()->subDays(30)]);

        $this->actingAs($this->staf())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pendaftaranHarian', fn ($deret): bool => collect($deret)
                    ->sum('count') === 0)
                ->etc());
    }

    /**
     * Status tanpa satu pun pendaftaran tidak ikut digambar. Irisan
     * bernilai nol tetap memakan warna di legenda dan membuat cincinnya
     * tampak terbagi padahal tidak.
     */
    #[Test]
    public function komposisi_status_menyembunyikan_yang_kosong(): void
    {
        Enrollment::factory()->count(2)->create(['status' => 'verified']);

        $this->actingAs($this->staf())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->count('komposisiStatus', 1)
                ->where('komposisiStatus.0.status', 'verified')
                ->where('komposisiStatus.0.count', 2)
                ->etc());
    }

    #[Test]
    public function dasbor_terbuka_ketika_belum_ada_data_sama_sekali(): void
    {
        $this->actingAs($this->staf())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('antrean.total', 0)
                ->count('komposisiStatus', 0)
                ->count('aktivitas', 0)
                ->count('pendaftaranHarian', 14)
                ->etc());
    }
}
