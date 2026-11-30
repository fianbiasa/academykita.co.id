<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menanam pengaturan program afiliasi.
 *
 * Ditulis sebagai migrasi, bukan ditambahkan ke SettingSeeder saja.
 * `deploy.sh` menjalankan `migrate --force` dan TIDAK menjalankan seeder
 * — dan itu memang benar: SettingSeeder memakai updateOrCreate, sehingga
 * menjalankannya di produksi akan mengembalikan nama lembaga, kontak,
 * SEO, dan nomor rekening ke nilai bawaan. Hanya kunci rahasia yang
 * dilindunginya.
 *
 * Tanpa migrasi ini, `setting('affiliate.commission_rate')` di produksi
 * bernilai null, CommissionRateResolver menjepitnya menjadi 0, dan
 * seluruh komisi lahir sebesar nol rupiah tanpa satu pun pesan galat.
 */
return new class extends Migration
{
    /**
     * @var list<array{string, string, string, string}>
     */
    private const SETTINGS = [
        ['affiliate.commission_rate', '10', 'string', 'Tarif komisi bawaan (persen)'],
        ['affiliate.hold_days', '14', 'string', 'Masa tahan komisi sebelum dapat dicairkan (hari)'],
        ['affiliate.cookie_days', '30', 'string', 'Umur penanda rujukan di peramban (hari)'],
        ['affiliate.minimum_payout', '500000', 'string', 'Minimum pengajuan pencairan (Rupiah)'],
        ['affiliate.tax_rate', '0', 'string', 'Potongan PPh atas komisi (persen, 0 = tidak memotong)'],
        ['affiliate.terms', '', 'text', 'Syarat program afiliasi yang dibaca afiliat'],
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as [$key, $value, $type, $label]) {
            /*
             * Baris yang sudah ada tidak disentuh. Migrasi yang diulang —
             * atau dijalankan di lingkungan yang penyemainya sudah lewat —
             * tidak boleh mengembalikan tarif yang sudah diubah Owner.
             */
            $exists = DB::table('settings')->where('key', $key)->exists();

            if ($exists) {
                continue;
            }

            DB::table('settings')->insert([
                'group' => 'affiliate',
                'key' => $key,
                'value' => $value,
                'type' => $type,
                'label' => $label,
                'is_secret' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        /*
         * Seluruh tabel settings disimpan sebagai SATU entri cache, dan
         * baris di atas ditulis lewat query builder — bukan lewat
         * SettingStore yang biasanya mengosongkannya sendiri. Tanpa baris
         * ini, migrasinya berjalan mulus, barisnya masuk, tetapi
         * `setting('affiliate.commission_rate')` tetap kosong sampai ada
         * yang membuang cache-nya. Tarif komisi terbaca nol, dan setiap
         * komisi lahir Rp0 tanpa satu pun pesan galat.
         */
        app(SettingStore::class)->flush();
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'affiliate')->delete();
    }
};
