<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tautan undangan grup WhatsApp pada formulir batch.
 *
 * Grupnya selalu dibuat panitia, tetapi tautannya sebelum ini hanya
 * beredar di percakapan pribadi staf lalu dikirim satu per satu kepada
 * peserta yang lunas — dan yang terlewat tidak pernah tahu grupnya ada.
 */
class TautanGrupWhatsAppBatchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return [
            'training_scheme_id' => TrainingScheme::factory()->create()->id,
            'code' => 'UJI-2026-01',
            'delivery_mode' => 'offline',
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonth()->addDays(3)->toDateString(),
            'quota' => 20,
            'price' => 2_500_000,
            'status' => 'open',
            ...$ganti,
        ];
    }

    #[Test]
    public function tautan_grup_tersimpan_bersama_batchnya(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'whatsapp_group_url' => 'https://chat.whatsapp.com/KmAcK3mi4Y',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('batches', [
            'code' => 'UJI-2026-01',
            'whatsapp_group_url' => 'https://chat.whatsapp.com/KmAcK3mi4Y',
        ]);
    }

    #[Test]
    public function batch_boleh_dibuat_tanpa_tautan_grup(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian())
            ->assertSessionHasNoErrors();

        $this->assertNull(Batch::sole()->whatsapp_group_url);
    }

    /**
     * Isinya dikirim mentah-mentah ke peserta lunas lewat WhatsApp. Satu
     * salah tempel — tautan meeting, tautan milik batch lain — langsung
     * tersebar ke seluruh angkatan dan tidak dapat ditarik kembali.
     */
    #[Test]
    public function tautan_yang_bukan_undangan_whatsapp_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'whatsapp_group_url' => 'https://meet.google.com/abc-defg-hij',
            ]))
            ->assertSessionHasErrors('whatsapp_group_url');

        $this->assertDatabaseCount('batches', 0);
    }

    /**
     * Grupnya milik satu angkatan, bukan milik skemanya. Ikut tersalin
     * berarti peserta batch baru diundang ke grup angkatan lama.
     */
    #[Test]
    public function salinan_batch_tidak_membawa_tautan_grup_lamanya(): void
    {
        $batch = Batch::factory()->create([
            'whatsapp_group_url' => 'https://chat.whatsapp.com/KmAcK3mi4Y',
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.duplicate', $batch))
            ->assertRedirect();

        $salinan = Batch::query()->where('id', '!=', $batch->id)->sole();

        $this->assertNull($salinan->whatsapp_group_url);
    }
}
