<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class, TrainingCatalogSeeder::class]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function staffPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'skema' => ['/admin/skema'],
            'batch' => ['/admin/batch'],
            'artikel' => ['/admin/artikel'],
            'korporat' => ['/admin/korporat'],
            'pesan' => ['/admin/pesan'],
        ];
    }

    #[Test]
    #[DataProvider('staffPages')]
    public function staf_dapat_membuka_halaman_operasional(string $uri): void
    {
        $this->actingAs(User::factory()->staff()->create())->get($uri)->assertOk();
    }

    #[Test]
    #[DataProvider('staffPages')]
    public function owner_dapat_membuka_halaman_operasional(string $uri): void
    {
        $this->actingAs(User::factory()->owner()->create())->get($uri)->assertOk();
    }

    #[Test]
    #[DataProvider('staffPages')]
    public function mentor_dan_peserta_ditolak_di_area_admin(string $uri): void
    {
        foreach ([UserRole::Mentor, UserRole::Participant] as $role) {
            $this->actingAs(User::factory()->role($role)->create())
                ->get($uri)
                ->assertForbidden();
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ownerOnlyPages(): array
    {
        return [
            'pengguna' => ['/admin/pengguna'],
            'pengaturan' => ['/admin/pengaturan'],
        ];
    }

    #[Test]
    #[DataProvider('ownerOnlyPages')]
    public function hanya_owner_yang_dapat_membuka_halaman_khusus(string $uri): void
    {
        $this->actingAs(User::factory()->owner()->create())->get($uri)->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get($uri)->assertForbidden();
    }

    #[Test]
    public function staf_dapat_membuat_skema_pelatihan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/skema', [
                'training_field_id' => TrainingScheme::first()->training_field_id,
                'code' => 'UJI01',
                'name' => 'Pelatihan Uji',
                'slug' => 'pelatihan-uji',
                'certification_body_id' => CertificationBody::query()->value('id'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/skema');

        $this->assertDatabaseHas('training_schemes', ['code' => 'UJI01']);
    }

    #[Test]
    public function kode_skema_harus_unik(): void
    {
        $existing = TrainingScheme::first();

        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/skema', [
                'training_field_id' => $existing->training_field_id,
                'code' => $existing->code,
                'name' => 'Duplikat',
                'slug' => 'duplikat',
                'certification_body_id' => CertificationBody::query()->value('id'),
            ])
            ->assertSessionHasErrors('code');
    }

    #[Test]
    public function batch_menolak_tanggal_selesai_sebelum_tanggal_mulai(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/batch', [
                'training_scheme_id' => TrainingScheme::first()->id,
                'code' => 'BTC-SALAH',
                'delivery_mode' => 'offline',
                'start_date' => '2026-06-10',
                'end_date' => '2026-06-05',
                'quota' => 20,
                'price' => 5_000_000,
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('end_date');
    }

    #[Test]
    public function batch_menolak_harga_early_bird_lebih_mahal_dari_harga_normal(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/batch', [
                'training_scheme_id' => TrainingScheme::first()->id,
                'code' => 'BTC-EB',
                'delivery_mode' => 'offline',
                'start_date' => now()->addMonth()->toDateString(),
                'end_date' => now()->addMonth()->addDays(3)->toDateString(),
                'quota' => 20,
                'price' => 5_000_000,
                'early_bird_price' => 6_000_000,
                'early_bird_until' => now()->addWeek()->toDateString(),
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('early_bird_price');
    }

    #[Test]
    public function menyalin_batch_menghasilkan_draf_dengan_kode_berbeda(): void
    {
        $batch = Batch::factory()->create(['status' => BatchStatus::Open]);

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/batch/{$batch->id}/salin")
            ->assertSessionHasNoErrors();

        $copy = Batch::whereKeyNot($batch->id)->sole();

        $this->assertSame(BatchStatus::Draft, $copy->status);
        $this->assertNotSame($batch->code, $copy->code);
        $this->assertSame($batch->training_scheme_id, $copy->training_scheme_id);
    }

    #[Test]
    public function owner_terakhir_tidak_dapat_diturunkan_perannya(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put("/admin/pengguna/{$owner->id}", [
                'name' => $owner->name,
                'email' => $owner->email,
                'role' => 'staff',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($owner->fresh()->isOwner());
    }

    #[Test]
    public function owner_dapat_diturunkan_bila_masih_ada_owner_lain(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put("/admin/pengguna/{$owner->id}", [
                'name' => $owner->name,
                'email' => $owner->email,
                'role' => 'staff',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($owner->fresh()->isStaff());
    }

    #[Test]
    public function staf_dapat_menindaklanjuti_permintaan_korporat(): void
    {
        $inquiry = CorporateInquiry::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->put("/admin/korporat/{$inquiry->id}", [
                'status' => 'quoted',
                'quoted_amount' => 45_000_000,
            ])
            ->assertSessionHasNoErrors();

        $inquiry->refresh();

        $this->assertSame('quoted', $inquiry->status->value);
        $this->assertSame($staff->id, $inquiry->handled_by);
        $this->assertNotNull($inquiry->handled_at);
    }

    #[Test]
    public function status_batal_wajib_menyertakan_alasan(): void
    {
        $inquiry = CorporateInquiry::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/korporat/{$inquiry->id}", ['status' => 'lost'])
            ->assertSessionHasErrors('lost_reason');
    }

    #[Test]
    public function staf_dapat_mengubah_status_pesan_masuk(): void
    {
        $message = ContactMessage::create([
            'name' => 'Budi',
            'email' => 'budi@contoh.test',
            'message' => 'Pertanyaan tentang jadwal pelatihan.',
        ]);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->put("/admin/pesan/{$message->id}", ['status' => 'replied'])
            ->assertSessionHasNoErrors();

        $message->refresh();

        $this->assertSame('replied', $message->status->value);
        $this->assertNotNull($message->replied_at);
        $this->assertSame($staff->id, $message->handled_by);
    }
}
