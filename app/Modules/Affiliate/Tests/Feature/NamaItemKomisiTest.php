<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliatePayout;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Event\Models\Event;
use App\Modules\Learning\Models\Course;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Nama item pada baris komisi.
 *
 * Item komisi bersifat polimorfik dan setiap modul menamai kolom
 * judulnya sendiri: acara dan kelas online memakai `title`, skema
 * pelatihan memakai `name`. Kedua layar komisi dahulu membaca `->name`
 * untuk semua jenis item sekaligus.
 *
 * Kesalahan itu tidak pernah menampakkan diri sebagai galat. Eloquent
 * mengembalikan null — bukan pengecualian — untuk atribut yang tidak ada
 * pada modelnya, sehingga setiap baris komisi tampil tanpa nama dan
 * halamannya tetap berstatus 200. Hanya tes yang membandingkan judul
 * sebenarnya yang dapat menangkapnya.
 */
class NamaItemKomisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function dasbor_afiliat_menampilkan_judul_acara(): void
    {
        $affiliate = Affiliate::factory()->create();
        $event = Event::factory()->create(['title' => 'Seminar K3 Konstruksi']);

        AffiliateCommission::factory()->for($affiliate)->create([
            'commissionable_type' => $event->getMorphClass(),
            'commissionable_id' => $event->id,
        ]);

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('commissions.data.0.item', 'Seminar K3 Konstruksi'));
    }

    #[Test]
    public function dasbor_afiliat_menampilkan_judul_kelas_online(): void
    {
        $affiliate = Affiliate::factory()->create();
        $course = Course::factory()->create(['title' => 'Kelas Dasar Keselamatan Kerja']);

        AffiliateCommission::factory()->for($affiliate)->create([
            'commissionable_type' => $course->getMorphClass(),
            'commissionable_id' => $course->id,
        ]);

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('commissions.data.0.item', 'Kelas Dasar Keselamatan Kerja'));
    }

    /**
     * Skema pelatihan satu-satunya yang memang memakai `name`. Dijaga
     * agar perbaikannya tidak sekadar menukar `name` menjadi `title`
     * untuk semua jenis item.
     */
    #[Test]
    public function dasbor_afiliat_menampilkan_nama_skema_pelatihan(): void
    {
        $affiliate = Affiliate::factory()->create();
        $scheme = TrainingScheme::factory()->create(['name' => 'Ahli K3 Umum']);

        AffiliateCommission::factory()->for($affiliate)->create([
            'commissionable_type' => $scheme->getMorphClass(),
            'commissionable_id' => $scheme->id,
        ]);

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('commissions.data.0.item', 'Ahli K3 Umum'));
    }

    /**
     * Komisi tanpa item — misalnya pendaftaran batch yang skemanya sudah
     * dihapus — tetap harus punya sebutan di layar afiliat.
     */
    #[Test]
    public function komisi_tanpa_item_memakai_sebutan_cadangan(): void
    {
        $affiliate = Affiliate::factory()->create();

        AffiliateCommission::factory()->for($affiliate)->create([
            'commissionable_type' => null,
            'commissionable_id' => null,
        ]);

        $this->actingAs($affiliate->user)
            ->get(route('affiliate.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('commissions.data.0.item', 'Transaksi'));
    }

    #[Test]
    public function detail_pencairan_di_admin_menampilkan_judul_acara(): void
    {
        $affiliate = Affiliate::factory()->create();
        $event = Event::factory()->create(['title' => 'Seminar K3 Migas']);
        $payout = AffiliatePayout::factory()->for($affiliate)->create();

        AffiliateCommission::factory()->for($affiliate)->create([
            'affiliate_payout_id' => $payout->id,
            'commissionable_type' => $event->getMorphClass(),
            'commissionable_id' => $event->id,
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.affiliates.payouts.show', $payout->reference))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('payout.commissions.0.item', 'Seminar K3 Migas'));
    }
}
