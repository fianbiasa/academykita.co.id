<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use App\Support\KontenHalaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Teks beranda yang dapat diubah dari area kerja.
 *
 * Yang dijaga di sini terutama satu hal: kolom kosong HARUS jatuh
 * kembali ke kamus. Tanpa itu, menyimpan formulir sekali saja — dengan
 * sebagian besar kolom sengaja dibiarkan kosong — akan mengosongkan
 * setengah beranda, dan tidak ada galat apa pun yang muncul.
 */
class KontenHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return ['card_schemes_value' => ':count Skema', ...$ganti];
    }

    private function konten(): KontenHalaman
    {
        return app(KontenHalaman::class);
    }

    #[Test]
    public function kolom_kosong_memakai_teks_kamus(): void
    {
        $nilai = $this->konten()->nilai('beranda');

        $this->assertSame(__('ui.home.headline'), $nilai['hero_headline']);
        $this->assertSame(__('ui.home.badge'), $nilai['hero_badge']);
        $this->assertCount(5, $nilai['advantages']);
        $this->assertCount(4, $nilai['why_cards']);
        $this->assertSame('Public & In-House', $nilai['card_audience_value']);
    }

    #[Test]
    public function kolom_yang_diisi_mengalahkan_kamus(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'hero_headline' => 'Judul Baru dari Admin',
            ]))
            ->assertSessionHasNoErrors();

        $nilai = $this->konten()->nilai('beranda');

        $this->assertSame('Judul Baru dari Admin', $nilai['hero_headline']);
        // Yang lain tetap memakai kamus, bukan ikut kosong.
        $this->assertSame(__('ui.home.badge'), $nilai['hero_badge']);
    }

    /**
     * Inilah jebakan terbesarnya: formulir dikirim dengan hampir seluruh
     * kolom kosong. Tanpa jatuh-balik, setengah beranda menjadi blank —
     * tanpa galat, tanpa baris log.
     */
    #[Test]
    public function menyimpan_formulir_kosong_tidak_mengosongkan_beranda(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian())
            ->assertSessionHasNoErrors();

        $nilai = $this->konten()->nilai('beranda');

        $this->assertSame(__('ui.home.headline'), $nilai['hero_headline']);
        $this->assertSame(__('ui.home.lead'), $nilai['hero_lead']);
        $this->assertCount(5, $nilai['advantages']);
        $this->assertCount(4, $nilai['why_cards']);
    }

    /**
     * Versi Inggris yang kosong jatuh ke kamus INGGRIS, bukan ke teks
     * Indonesia. Menjatuhkannya ke Indonesia akan menyelipkan satu
     * kalimat berbahasa Indonesia di tengah halaman berbahasa Inggris.
     */
    #[Test]
    public function versi_inggris_yang_kosong_memakai_kamus_inggris(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'hero_headline' => 'Judul Indonesia Saja',
            ]));

        app()->setLocale('en');
        $nilai = $this->konten()->nilai('beranda');

        $this->assertSame(__('ui.home.headline', [], 'en'), $nilai['hero_headline']);
        $this->assertNotSame('Judul Indonesia Saja', $nilai['hero_headline']);
    }

    /**
     * Angka di kartu "9 Skema" dihitung otomatis. Membiarkan staf
     * mengetik angkanya berarti kartu itu dapat berbunyi "12 Skema"
     * sementara katalognya berisi sembilan — dan tidak ada yang akan
     * menyadarinya sampai ada calon peserta yang menghitung sendiri.
     */
    #[Test]
    public function kartu_berangka_wajib_memuat_penanda_hitungnya(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'card_schemes_value' => '12 Skema',
            ]))
            ->assertSessionHasErrors('card_schemes_value');

        $this->assertSame(
            __('ui.home.card_schemes_value'),
            $this->konten()->nilai('beranda')['card_schemes_value'],
        );
    }

    #[Test]
    public function baris_kosong_pada_daftar_tidak_ikut_tersimpan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'advantages' => ['Poin pertama', '', '   ', 'Poin kedua'],
                'why_cards' => [
                    ['nilai' => '80% Praktik', 'label' => 'Di lapangan'],
                    ['nilai' => '', 'label' => 'Tanpa nilai'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $nilai = $this->konten()->nilai('beranda');

        $this->assertSame(['Poin pertama', 'Poin kedua'], $nilai['advantages']);
        $this->assertCount(1, $nilai['why_cards']);
        $this->assertSame('80% Praktik', $nilai['why_cards'][0]['nilai']);
    }

    #[Test]
    public function foto_hero_tersimpan_dan_dapat_dihapus(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'hero_photo' => UploadedFile::fake()->image('hero.jpg', 800, 800),
            ]))
            ->assertSessionHasNoErrors();

        $jalur = app(SettingStore::class)->get('beranda.hero_photo');

        $this->assertIsString($jalur);
        Storage::disk('public')->assertExists($jalur);

        $this->actingAs($owner)
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'hapus_hero_photo' => '1',
            ]))
            ->assertSessionHasNoErrors();

        /*
         * Yang diuji adalah nilai yang diterima beranda, bukan bentuk
         * penyimpanannya: SettingStore menormalkan null menjadi string
         * kosong, dan beranda hanya peduli bahwa fotonya tidak ada.
         */
        $this->assertNull($this->konten()->nilai('beranda')['hero_photo']);
        Storage::disk('public')->assertMissing($jalur);
    }

    /**
     * Daftar disimpan utuh-menggantikan, jadi mengosongkan seluruh
     * barisnya harus mengembalikannya ke bawaan — bukan membuat bagian
     * itu hilang dari beranda.
     */
    #[Test]
    public function daftar_yang_dikosongkan_kembali_ke_bawaan(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->put(route('admin.konten.update', 'beranda'), $this->isian([
            'advantages' => ['Hanya satu poin'],
        ]));

        $this->assertSame(['Hanya satu poin'], $this->konten()->nilai('beranda')['advantages']);

        $this->actingAs($owner)->put(route('admin.konten.update', 'beranda'), $this->isian([
            'advantages' => ['', '  '],
        ]));

        $this->assertCount(5, $this->konten()->nilai('beranda')['advantages']);
    }

    #[Test]
    public function staf_tidak_dapat_mengubah_konten_halaman(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.konten.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->staff()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'hero_headline' => 'Disusupi staf',
            ]))
            ->assertForbidden();

        $this->assertSame(
            __('ui.home.headline'),
            $this->konten()->nilai('beranda')['hero_headline'],
        );
    }

    #[Test]
    public function halaman_yang_tidak_terdaftar_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'halaman-karangan'), $this->isian())
            ->assertNotFound();
    }

    #[Test]
    public function beranda_menerima_konten_yang_sudah_diselesaikan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.konten.update', 'beranda'), $this->isian([
                'hero_headline' => 'Judul dari Pengaturan',
            ]));

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('konten.hero_headline', 'Judul dari Pengaturan'));
    }
}
