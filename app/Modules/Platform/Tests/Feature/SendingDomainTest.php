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
use App\Modules\Platform\Services\Kirim\KirimClient;
use App\Modules\Platform\Services\Kirim\SendingDomainList;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pemilihan domain pengirim di halaman integrasi.
 *
 * Sumber: https://panduan.kirim.id/email/developer/autentikasi-api-key
 *         https://panduan.kirim.id/email/memulai/verifikasi-domain-pengirim
 */
class SendingDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function configureKirim(): void
    {
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));
    }

    /**
     * @param  list<array<string, mixed>>  $domains
     */
    private function fakeAccount(array $domains): void
    {
        Http::fake([
            'api.kirim.id/v1/account' => Http::response([
                'email' => ['coins' => 250, 'domains' => $domains],
            ]),
        ]);
    }

    #[Test]
    public function domain_diambil_dari_akun_kirim_id(): void
    {
        $this->configureKirim();
        $this->fakeAccount([
            ['id' => 7, 'domain' => 'academykita.co.id', 'status' => 'active'],
        ]);

        $this->assertSame(
            [['id' => 7, 'domain' => 'academykita.co.id', 'status' => 'active', 'isReady' => true]],
            app(SendingDomainList::class)->all(),
        );
    }

    /**
     * Owner perlu memilih domainnya sebelum verifikasi DNS selesai, agar
     * pengiriman langsung jalan begitu statusnya berubah. Daftar yang
     * diam-diam dipendekkan juga menyembunyikan alasan email belum terkirim.
     */
    #[Test]
    public function domain_yang_belum_aktif_tetap_tampil_beserta_statusnya(): void
    {
        $this->configureKirim();
        $this->fakeAccount([
            ['id' => 7, 'domain' => 'academykita.co.id', 'status' => 'pending_dns'],
        ]);

        $domains = app(SendingDomainList::class)->all();

        $this->assertCount(1, $domains);
        $this->assertSame('pending_dns', $domains[0]['status']);
        $this->assertFalse($domains[0]['isReady']);
    }

    #[Test]
    public function tanpa_kunci_api_tidak_ada_permintaan_ke_layanan_luar(): void
    {
        Http::fake();

        $this->assertSame([], app(SendingDomainList::class)->all());

        Http::assertNothingSent();
    }

    /**
     * Halaman integrasi justru tempat Owner memperbaiki kunci API yang
     * salah. Ia tidak boleh ikut rusak ketika kunci itu ditolak.
     */
    #[Test]
    public function kunci_api_yang_ditolak_tidak_merusak_halaman(): void
    {
        $this->configureKirim();

        Http::fake([
            'api.kirim.id/v1/account' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->assertSame([], app(SendingDomainList::class)->all());

        $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/integrasi')
            ->assertOk();
    }

    /**
     * Daftar domain menuntut satu permintaan ke kirim.id. Menunggunya
     * sebelum halaman tampil membuat layanan luar yang lambat menahan
     * halaman tempat Owner memperbaiki integrasinya.
     */
    #[Test]
    public function daftar_domain_ditunda_sampai_halaman_tampil(): void
    {
        $this->configureKirim();
        $this->fakeAccount([
            ['id' => 7, 'domain' => 'academykita.co.id', 'status' => 'active'],
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/integrasi')
            ->assertInertia(fn (Assert $page): Assert => $page
                ->missing('sendingDomains')
                ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                    ->where('sendingDomains.0.domain', 'academykita.co.id')
                    ->where('sendingDomains.0.isReady', true),
                ),
            );
    }
}
