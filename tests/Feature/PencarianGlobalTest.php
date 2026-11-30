<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\ParticipantProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pencarian global, publik maupun area kerja.
 */
class PencarianGlobalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    // --- Publik --------------------------------------------------------------

    #[Test]
    public function pencarian_publik_menemukan_skema_yang_terbit(): void
    {
        TrainingScheme::factory()->create([
            'name' => 'Ahli K3 Umum',
            'is_published' => true,
        ]);

        $this->get(route('search', ['q' => 'Ahli K3']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/search')
                ->has('results.schemes', 1)
                ->where('results.schemes.0.title', 'Ahli K3 Umum'));
    }

    #[Test]
    public function skema_yang_belum_terbit_tidak_ikut_ditemukan(): void
    {
        TrainingScheme::factory()->create([
            'name' => 'Skema Rahasia Belum Terbit',
            'is_published' => false,
        ]);

        $this->get(route('search', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('results.total', 0));
    }

    #[Test]
    public function tanpa_kata_kunci_belum_ada_hasil_yang_dicari(): void
    {
        $this->get(route('search'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('results', null));
    }

    /**
     * Halaman hasil bergantung pada kata kunci dan menggandakan halaman
     * yang sudah punya alamatnya sendiri.
     */
    #[Test]
    public function halaman_hasil_ditandai_noindex(): void
    {
        $this->get(route('search', ['q' => 'k3']))
            ->assertSee('name="robots" content="noindex, follow"', false);
    }

    /**
     * Tanda persen punya arti khusus pada LIKE: tanpa penanganan, mengetik
     * "%" mencocokkan seluruh isi katalog.
     *
     * Penanganannya membuang tanda itu, bukan melolosinya dengan garis
     * miring terbalik. Pelolosan hanya bekerja di MySQL/MariaDB — SQLite
     * tidak punya karakter pelolos bawaan untuk LIKE — sehingga pencarian
     * akan berperilaku beda antara pengembangan dan produksi.
     *
     * Setelah dibuang, kata kunci "%" tidak menyisakan apa pun untuk
     * dicari, dan hasilnya sama dengan membuka halaman pencarian tanpa
     * mengetik apa-apa: tidak ada hasil, bukan seluruh katalog.
     */
    #[Test]
    public function karakter_khusus_like_tidak_mencocokkan_semuanya(): void
    {
        TrainingScheme::factory()->count(3)->create(['is_published' => true]);

        $this->get(route('search', ['q' => '%']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('keyword', '')
                ->where('results', null));
    }

    // --- Area kerja ----------------------------------------------------------

    #[Test]
    public function staf_dapat_mencari_pendaftaran_lewat_nomornya(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.search', ['q' => $enrollment->registration_number]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/search')
                ->has('results.enrollments', 1));
    }

    #[Test]
    public function staf_dapat_mencari_peserta_lewat_emailnya(): void
    {
        $participant = User::factory()->participant()->create([
            'email' => 'budi.santoso@contoh.test',
        ]);
        Enrollment::factory()->create(['user_id' => $participant->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.search', ['q' => 'budi.santoso']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('results.total', 2));
    }

    /**
     * NIK tidak pernah dikirim ke klien di halaman admin mana pun, dan
     * pencarian tidak boleh menjadi pengecualiannya.
     */
    #[Test]
    public function hasil_pencarian_tidak_pernah_memuat_nik(): void
    {
        $participant = User::factory()->participant()->create(['name' => 'Budi Santoso']);

        ParticipantProfile::create([
            'user_id' => $participant->id,
            'nik' => '3401234567890001',
        ]);

        Enrollment::factory()->create(['user_id' => $participant->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.search', ['q' => 'Budi']))
            ->assertOk()
            ->assertDontSee('3401234567890001');
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_pencarian_area_kerja(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.search', ['q' => 'apa saja']))
            ->assertForbidden();
    }
}
