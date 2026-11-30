<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Tests\Feature;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Enums\PayoutStatus;
use App\Modules\Affiliate\Exceptions\PayoutNotAllowed;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliatePayout;
use App\Modules\Affiliate\Services\PayoutRequester;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pencairan komisi, dari pengajuan afiliat sampai transfer staf.
 *
 * Seluruhnya menyangkut uang yang keluar, jadi yang paling dijaga di sini
 * adalah dua hal: komisi tidak boleh masuk ke dua pengajuan sekaligus,
 * dan penolakan harus mengembalikan uangnya ke saldo — bukan menguapkannya.
 */
class PayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function affiliateWithBalance(float $amount = 1_000_000): Affiliate
    {
        $affiliate = Affiliate::factory()->create();

        AffiliateCommission::factory()->for($affiliate)->matured()->create(['amount' => $amount]);

        return $affiliate;
    }

    // --- Pengajuan ------------------------------------------------------

    #[Test]
    public function pengajuan_mengikat_komisi_matang_dan_mengosongkan_saldo(): void
    {
        $affiliate = $this->affiliateWithBalance();

        $payout = app(PayoutRequester::class)->request($affiliate);

        $this->assertSame(1_000_000.0, (float) $payout->gross_amount);
        $this->assertSame(PayoutStatus::Requested, $payout->status);
        $this->assertSame(0.0, (float) $affiliate->refresh()->withdrawableBalance());
    }

    /**
     * Komisi yang masih dalam masa tahan tidak boleh ikut tercairkan.
     */
    #[Test]
    public function komisi_dalam_masa_tahan_tidak_ikut_diajukan(): void
    {
        $affiliate = $this->affiliateWithBalance();
        AffiliateCommission::factory()->for($affiliate)->create(['amount' => 777_000]);

        $payout = app(PayoutRequester::class)->request($affiliate);

        $this->assertSame(1_000_000.0, (float) $payout->gross_amount);
    }

    #[Test]
    public function pengajuan_di_bawah_minimum_ditolak(): void
    {
        $affiliate = $this->affiliateWithBalance(100_000);

        $this->expectException(PayoutNotAllowed::class);
        $this->expectExceptionMessageMatches('/Minimum pencairan/');

        app(PayoutRequester::class)->request($affiliate);
    }

    #[Test]
    public function pengajuan_tanpa_saldo_ditolak(): void
    {
        $this->expectException(PayoutNotAllowed::class);

        app(PayoutRequester::class)->request(Affiliate::factory()->create());
    }

    /**
     * Tanpa rekening, staf tidak punya tujuan transfer — dan pengajuan
     * yang menggantung hanya menimbulkan telepon.
     */
    #[Test]
    public function pengajuan_tanpa_rekening_ditolak(): void
    {
        $affiliate = $this->affiliateWithBalance();
        $affiliate->update(['bank_account_number' => null]);

        $this->expectException(PayoutNotAllowed::class);
        $this->expectExceptionMessageMatches('/rekening/');

        app(PayoutRequester::class)->request($affiliate->refresh());
    }

    /**
     * Dua klik beruntun pada tombol pengajuan. Yang kedua tidak boleh
     * menemukan komisi apa pun untuk diikat — kalau tidak, KITA membayar
     * dua kali untuk komisi yang sama.
     */
    #[Test]
    public function pengajuan_kedua_tidak_mengikat_komisi_yang_sama(): void
    {
        $affiliate = $this->affiliateWithBalance();

        app(PayoutRequester::class)->request($affiliate);

        $this->expectException(PayoutNotAllowed::class);

        app(PayoutRequester::class)->request($affiliate->refresh());
    }

    /**
     * Potongan PPh disalin ke baris pencairan. Mengubah tarifnya besok
     * tidak boleh mengubah pencairan yang sudah terjadi.
     */
    #[Test]
    public function potongan_pph_dihitung_dan_disalin(): void
    {
        setting()->set('affiliate.tax_rate', '2.5');
        $affiliate = $this->affiliateWithBalance(1_000_000);

        $payout = app(PayoutRequester::class)->request($affiliate);

        $this->assertSame(25_000.0, (float) $payout->tax_amount);
        $this->assertSame(975_000.0, (float) $payout->net_amount);
    }

    #[Test]
    public function rekening_disalin_saat_pengajuan(): void
    {
        $affiliate = $this->affiliateWithBalance();
        $nomorLama = $affiliate->bank_account_number;

        $payout = app(PayoutRequester::class)->request($affiliate);

        $affiliate->update(['bank_account_number' => '9999999999']);

        $this->assertSame($nomorLama, $payout->refresh()->bank_account_number);
    }

    // --- Pemrosesan staf ------------------------------------------------

    #[Test]
    public function staf_tanpa_hak_tidak_dapat_memproses_pencairan(): void
    {
        $payout = AffiliatePayout::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.affiliates.payouts.update', $payout->reference), [
                'status' => PayoutStatus::Approved->value,
            ])
            ->assertForbidden();
    }

    #[Test]
    public function menandai_lunas_tanpa_bukti_transfer_ditolak(): void
    {
        $payout = AffiliatePayout::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.affiliates.payouts.update', $payout->reference), [
                'status' => PayoutStatus::Paid->value,
            ])
            ->assertSessionHasErrors([
                'proof' => 'Bukti transfer wajib diunggah saat menandai pencairan sudah ditransfer.',
            ]);
    }

    #[Test]
    public function menandai_lunas_menutup_komisi_di_dalamnya(): void
    {
        Storage::fake('public');

        $affiliate = $this->affiliateWithBalance();
        $payout = app(PayoutRequester::class)->request($affiliate);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.affiliates.payouts.update', $payout->reference), [
                'status' => PayoutStatus::Paid->value,
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(PayoutStatus::Paid, $payout->refresh()->status);
        $this->assertSame(CommissionStatus::Paid, AffiliateCommission::sole()->status);
    }

    /**
     * Penolakan melepas komisinya kembali menjadi saldo siap cair. Tanpa
     * pelepasan ini, uang afiliat terkunci selamanya di pengajuan yang
     * ditolak — dan tidak ada layar mana pun yang menunjukkan ke mana
     * perginya.
     */
    #[Test]
    public function menolak_pencairan_mengembalikan_saldo_afiliat(): void
    {
        $affiliate = $this->affiliateWithBalance();
        $payout = app(PayoutRequester::class)->request($affiliate);

        $this->assertSame(0.0, (float) $affiliate->refresh()->withdrawableBalance());

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.affiliates.payouts.update', $payout->reference), [
                'status' => PayoutStatus::Rejected->value,
                'notes' => 'Rekening tidak cocok dengan nama afiliat.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1_000_000.0, (float) $affiliate->refresh()->withdrawableBalance());
        $this->assertSame(CommissionStatus::Matured, AffiliateCommission::sole()->status);
    }

    #[Test]
    public function pencairan_yang_sudah_selesai_tidak_dapat_diubah_lagi(): void
    {
        $payout = AffiliatePayout::factory()->create(['status' => PayoutStatus::Rejected]);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.affiliates.payouts.update', $payout->reference), [
                'status' => PayoutStatus::Approved->value,
            ])
            ->assertSessionHasErrors('status');
    }
}
