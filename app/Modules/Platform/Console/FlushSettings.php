<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Console\Command;

/**
 * Mengosongkan cache pengaturan.
 *
 * Seluruh tabel `settings` disimpan sebagai SATU entri cache, sehingga
 * baris yang ditambahkan di luar SettingStore — migrasi yang menulis
 * lewat query builder, misalnya — tidak pernah terlihat sampai entri itu
 * dibuang.
 *
 * Kejadian nyata yang melahirkan perintah ini: migrasi penanam pengaturan
 * afiliasi berjalan mulus di produksi, barisnya masuk, tetapi
 * `setting('affiliate.commission_rate')` tetap kosong. Tarif komisi
 * terbaca nol, dan setiap komisi akan lahir Rp0 tanpa satu pun pesan
 * galat.
 *
 * Dipanggil `deploy.sh` tepat setelah migrasi. Sengaja tidak memakai
 * `cache:clear`, yang akan ikut membuang seluruh cache lain —
 * pemeriksaan Gravatar, hasil kueri, dan apa pun yang kebetulan hangat.
 */
class FlushSettings extends Command
{
    protected $signature = 'platform:flush-settings';

    protected $description = 'Mengosongkan cache pengaturan agar baris terbaru terbaca';

    public function handle(SettingStore $settings): int
    {
        $settings->flush();

        $this->info('Cache pengaturan dikosongkan.');

        return self::SUCCESS;
    }
}
