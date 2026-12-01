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
use App\Modules\Platform\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penyemai pengaturan dijalankan ulang setiap ada pengaturan baru,
 * termasuk di produksi.
 *
 * Yang dijaga di sini satu kalimat: menjalankannya ulang TIDAK BOLEH
 * mengubah apa pun yang sudah diatur Owner. Dulu hanya rahasia yang
 * dilindungi, dan satu kali jalan mengembalikan kode merchant Duitku,
 * email pengirim, dan nama session WaSend ke kosong sekaligus —
 * pembayaran, email, dan WhatsApp mati bersamaan tanpa satu pun pesan
 * galat.
 */
class SeederPengaturanTest extends TestCase
{
    use RefreshDatabase;

    private function semai(): void
    {
        $this->seed(SettingSeeder::class);
    }

    /**
     * Pagar yang sebenarnya.
     */
    #[Test]
    public function menjalankan_ulang_tidak_menimpa_nilai_yang_sudah_diatur(): void
    {
        $this->semai();

        $settings = app(SettingStore::class);
        $settings->set('integration.duitku.merchant_code', 'DS38829');
        $settings->set('contact.email', 'halo@academykita.co.id');

        $this->semai();

        $this->assertSame('DS38829', $settings->get('integration.duitku.merchant_code'));
        $this->assertSame('halo@academykita.co.id', $settings->get('contact.email'));
    }

    #[Test]
    public function rahasia_yang_sudah_terisi_juga_tidak_ditimpa(): void
    {
        $this->semai();

        $settings = app(SettingStore::class);
        $settings->setSecret('integration.kirim.api_key', 'api_kirim_rahasia');

        $this->semai();

        $this->assertSame('api_kirim_rahasia', $settings->get('integration.kirim.api_key'));
    }

    /**
     * Alasan seeder ini dijalankan ulang sama sekali: mengisi pengaturan
     * yang baru ditambahkan kode.
     */
    #[Test]
    public function pengaturan_yang_belum_ada_tetap_terisi(): void
    {
        $this->semai();

        Setting::where('key', 'certificate.signatory_role')->delete();

        $this->semai();

        $this->assertSame(
            'Direktur',
            app(SettingStore::class)->get('certificate.signatory_role'),
        );
    }

    /**
     * Label dan tipe milik kode, bukan milik Owner — keduanya boleh
     * disegarkan agar perubahan kata di halaman pengaturan ikut sampai.
     */
    #[Test]
    public function keterangan_kolom_tetap_disegarkan(): void
    {
        $this->semai();

        Setting::where('key', 'contact.email')->update(['label' => 'Label usang']);

        $this->semai();

        $this->assertSame(
            'Email resmi',
            Setting::where('key', 'contact.email')->value('label'),
        );
    }
}
