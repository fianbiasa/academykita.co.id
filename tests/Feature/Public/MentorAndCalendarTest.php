<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Corporate\Models\Company;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Enums\BatchMentorRole;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\MentorProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\ResponseFactory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MentorAndCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class, TrainingCatalogSeeder::class]);
    }

    /**
     * Memicu partial reload Inertia. Deferred prop hanya dikirim pada
     * permintaan lanjutan yang membawa header ini, bukan lewat query string.
     *
     * @return array<string, string>
     */
    private function partial(string $component, string $prop): array
    {
        return [
            'X-Inertia' => 'true',
            // Versi aset harus cocok, kalau tidak Inertia membalas 409 untuk
            // memaksa peramban memuat ulang halaman penuh.
            'X-Inertia-Version' => (string) app(ResponseFactory::class)->getVersion(),
            'X-Inertia-Partial-Component' => $component,
            'X-Inertia-Partial-Data' => $prop,
        ];
    }

    private function publishedMentor(): User
    {
        $profile = MentorProfile::factory()->create(['is_published' => true]);

        return $profile->user;
    }

    #[Test]
    public function detail_pengajar_dapat_diakses(): void
    {
        $mentor = $this->publishedMentor();

        $this->get("/pengajar/{$mentor->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/mentors/show')
                ->where('mentor.name', $mentor->name));
    }

    #[Test]
    public function pengajar_yang_belum_dipublikasikan_tidak_dapat_diakses(): void
    {
        $profile = MentorProfile::factory()->create(['is_published' => false]);

        $this->get("/pengajar/{$profile->user->id}")->assertNotFound();
    }

    #[Test]
    public function pengajar_nonaktif_tidak_dapat_diakses(): void
    {
        $mentor = $this->publishedMentor();
        $mentor->update(['is_active' => false]);

        $this->get("/pengajar/{$mentor->id}")->assertNotFound();
    }

    #[Test]
    public function pengguna_bukan_mentor_tidak_dapat_diakses_lewat_url_pengajar(): void
    {
        $staff = User::factory()->staff()->create();

        $this->get("/pengajar/{$staff->id}")->assertNotFound();
    }

    #[Test]
    public function nomor_lisensi_hanya_tampil_untuk_asesor(): void
    {
        $profile = MentorProfile::factory()->create([
            'is_published' => true,
            'is_assessor' => false,
            'assessor_license_number' => 'MET.000.11111.2222',
        ]);

        $this->get("/pengajar/{$profile->user->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('mentor.assessorLicenseNumber', null));
    }

    #[Test]
    public function skema_yang_diampu_ditelusuri_lewat_penugasan_batch(): void
    {
        $mentor = $this->publishedMentor();
        $batch = Batch::factory()->create(['status' => BatchStatus::Open]);
        $batch->mentors()->attach($mentor->id, ['role' => BatchMentorRole::Lead->value]);

        // Respons partial reload berupa JSON Inertia, bukan halaman penuh,
        // sehingga propsnya dibaca langsung.
        $schemes = $this->get(
            "/pengajar/{$mentor->id}",
            $this->partial('public/mentors/show', 'schemes'),
        )->assertOk()->json('props.schemes');

        $this->assertCount(1, $schemes);
        $this->assertSame($batch->scheme->name, $schemes[0]['name']);
    }

    #[Test]
    public function kalender_mengelompokkan_batch_per_tanggal_mulai(): void
    {
        $batch = Batch::factory()->create([
            'status' => BatchStatus::Open,
            'start_date' => today()->addDays(10),
            'end_date' => today()->addDays(13),
        ]);

        $calendar = $this->get('/jadwal', $this->partial('public/batches/index', 'calendar'))
            ->assertOk()
            ->json('props.calendar');

        $key = today()->addDays(10)->toDateString();

        $this->assertArrayHasKey($key, $calendar);
        $this->assertCount(1, $calendar[$key]);
        $this->assertSame($batch->code, $calendar[$key][0]['code']);
    }

    #[Test]
    public function kalender_tidak_memuat_batch_privat_perusahaan(): void
    {
        $company = Company::factory()->create();
        Batch::factory()->create([
            'status' => BatchStatus::Open,
            'company_id' => $company->id,
            'start_date' => today()->addDays(5),
            'end_date' => today()->addDays(8),
        ]);

        $this->assertSame(
            [],
            $this->get('/jadwal', $this->partial('public/batches/index', 'calendar'))
                ->assertOk()
                ->json('props.calendar'),
        );
    }

    #[Test]
    public function kalender_tidak_memuat_batch_draf(): void
    {
        Batch::factory()->draft()->create([
            'start_date' => today()->addDays(5),
            'end_date' => today()->addDays(8),
        ]);

        $this->assertSame(
            [],
            $this->get('/jadwal', $this->partial('public/batches/index', 'calendar'))
                ->assertOk()
                ->json('props.calendar'),
        );
    }
}
