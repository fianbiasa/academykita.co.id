<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Baris pengaturan yang ditulis di LUAR SettingStore.
 *
 * SettingManagementTest sudah menjaga pembuangan cache ketika Owner
 * menyimpan lewat halaman pengaturan — jalur yang memang memanggil
 * SettingStore dan mengosongkan cache-nya sendiri. Yang belum dijaga
 * adalah jalur migrasi, yang menulis lewat query builder.
 *
 * Seluruh tabel `settings` disimpan sebagai SATU entri cache, sehingga
 * tulisan di luar store tidak pernah terlihat sampai entri itu dibuang.
 *
 * Kejadian nyata: migrasi penanam pengaturan afiliasi berjalan mulus di
 * produksi, barisnya masuk, tetapi `setting('affiliate.commission_rate')`
 * tetap kosong. Tarif komisi terbaca nol — dan setiap komisi untuk
 * afiliat tanpa tarif khusus akan lahir Rp0 tanpa satu pun pesan galat.
 */
class FlushSettingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function baris_yang_ditulis_langsung_terbaca_setelah_cache_dibuang(): void
    {
        // Menghangatkan cache lebih dulu, persis seperti permintaan web
        // mana pun yang membaca nama lembaga.
        setting('company.name');

        DB::table('settings')->insert([
            'group' => 'uji',
            'key' => 'uji.kunci_baru',
            'value' => 'terisi',
            'type' => 'string',
            'label' => 'Kunci uji',
            'is_secret' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('platform:flush-settings')->assertSuccessful();

        $this->assertSame('terisi', setting('uji.kunci_baru'));
    }

    /**
     * Pagar untuk deploy: langkah pengosongan cache harus tetap ada di
     * skrip deploy, dan harus berjalan SETELAH migrasi. Tanpa itu, setiap
     * migrasi pengaturan di masa depan mengulang kejadian yang sama.
     */
    #[Test]
    public function skrip_deploy_mengosongkan_cache_pengaturan_setelah_migrasi(): void
    {
        $skrip = (string) file_get_contents(base_path('deploy.sh'));

        $posisiMigrasi = mb_strpos($skrip, 'php artisan migrate --force');
        $posisiFlush = mb_strpos($skrip, 'php artisan platform:flush-settings');

        $this->assertIsInt($posisiMigrasi, 'Langkah migrasi tidak ditemukan di deploy.sh.');
        $this->assertIsInt($posisiFlush, 'deploy.sh tidak mengosongkan cache pengaturan.');
        $this->assertGreaterThan(
            $posisiMigrasi,
            $posisiFlush,
            'Cache pengaturan harus dikosongkan SETELAH migrasi, bukan sebelumnya.',
        );
    }
}
