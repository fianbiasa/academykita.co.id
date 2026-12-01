<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Jejak perubahan status batch.
 *
 * Pernah terjadi: dua batch mendadak berstatus "Dibatalkan", dan tidak
 * seorang pun mengaku mengubahnya. Log akses membuktikan perubahannya
 * datang dari formulir admin, tetapi aplikasi sendiri tidak menyimpan
 * satu pun catatan — yang tersisa hanya kolom updated_at, yang tidak
 * menyebutkan siapa maupun dari status apa.
 *
 * Membatalkan sebuah batch menyembunyikannya dari situs publik,
 * menghentikan pendaftaran, dan menyentuh peserta yang mungkin sudah
 * membayar. Tindakan sebesar itu tidak boleh tanpa jejak.
 */
class JejakPerubahanBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function isian(Batch $batch, BatchStatus $status): array
    {
        return [
            'training_scheme_id' => $batch->training_scheme_id,
            'code' => $batch->code,
            'status' => $status->value,
            'delivery_mode' => $batch->delivery_mode->value,
            'start_date' => $batch->start_date->toDateString(),
            'end_date' => $batch->end_date->toDateString(),
            'quota' => $batch->quota,
            'price' => $batch->price,
        ];
    }

    private function batch(): Batch
    {
        return Batch::factory()->create([
            'status' => BatchStatus::Open,
            'training_scheme_id' => TrainingScheme::factory(),
        ]);
    }

    #[Test]
    public function membatalkan_batch_meninggalkan_jejak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.batches.update', $batch), $this->isian($batch, BatchStatus::Cancelled))
            ->assertSessionHasNoErrors();

        $jejak = ActivityLog::sole();

        $this->assertSame('batch.status_changed', $jejak->action);
        $this->assertSame('open', $jejak->properties['dari'] ?? null);
        $this->assertSame('cancelled', $jejak->properties['menjadi'] ?? null);
    }

    /**
     * Siapa yang mengubahnya adalah pertanyaan pertama yang muncul, dan
     * jejak tanpa pelaku tidak menjawab apa pun.
     */
    #[Test]
    public function jejaknya_menyebut_siapa_yang_mengubah(): void
    {
        $batch = $this->batch();
        $staf = User::factory()->staff()->create();

        $this->actingAs($staf)
            ->put(route('admin.batches.update', $batch), $this->isian($batch, BatchStatus::Cancelled));

        $jejak = ActivityLog::sole();

        $this->assertSame($staf->id, $jejak->user_id);
        $this->assertSame($staf->name, $jejak->actor_name);
    }

    /**
     * Jejak yang mencatat segalanya tidak terbaca ketika benar-benar
     * dibutuhkan. Menyunting harga atau kuota bukan tindakan yang
     * menyembunyikan batch dari publik.
     */
    #[Test]
    public function menyunting_tanpa_mengganti_status_tidak_dicatat(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.batches.update', $batch), [
                ...$this->isian($batch, BatchStatus::Open),
                'quota' => $batch->quota + 5,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, ActivityLog::count());
    }

    #[Test]
    public function mengarsipkan_batch_meninggalkan_jejak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->owner()->create())
            ->delete(route('admin.batches.destroy', $batch));

        $this->assertSame('batch.archived', ActivityLog::sole()->action);
    }
}
