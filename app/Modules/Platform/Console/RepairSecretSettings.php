<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Memulihkan kunci rahasia yang terlanjur terenkripsi berlapis.
 *
 * Halaman Pengaturan Sistem dahulu mengirim nilai mentah pengaturan
 * rahasia ke peramban — yaitu blob terenkripsinya — lalu menyimpannya
 * kembali apa adanya. Setiap kali halaman itu disimpan, satu lapis
 * enkripsi bertambah, dan kunci API yang sebenarnya terkubur di
 * dalamnya.
 *
 * Gejalanya tidak pernah menunjuk ke sini: penyedia membalas "401
 * Invalid or revoked API key", seolah kuncinya dicabut. Di produksi,
 * seluruh email berhenti terkirim dua kali karena sebab ini.
 *
 * Perintah ini mengupas lapisannya satu per satu sampai yang tersisa
 * bukan lagi blob terenkripsi, lalu menyimpannya kembali dengan satu
 * lapis sebagaimana mestinya.
 */
class RepairSecretSettings extends Command
{
    protected $signature = 'platform:repair-secrets {--dry-run : Tampilkan temuannya tanpa mengubah apa pun}';

    protected $description = 'Memulihkan kunci rahasia yang terenkripsi berlapis';

    /** Pagar terhadap data yang bentuknya tidak terduga. */
    private const MAKS_LAPIS = 10;

    public function handle(SettingStore $settings): int
    {
        $kering = (bool) $this->option('dry-run');
        $diperbaiki = 0;

        foreach (Setting::where('is_secret', true)->get() as $setting) {
            $mentah = (string) $setting->value;

            if ($mentah === '') {
                continue;
            }

            $lapis = $this->hitungLapis($mentah);

            if ($lapis <= 1) {
                $this->line("  {$setting->key}: utuh");

                continue;
            }

            $this->warn("  {$setting->key}: {$lapis} lapis enkripsi");

            if ($kering) {
                $diperbaiki++;

                continue;
            }

            $asli = $this->kupas($mentah);

            if ($asli === null) {
                $this->error("  {$setting->key}: gagal dikupas, dibiarkan apa adanya");

                continue;
            }

            $settings->setSecret($setting->key, $asli);
            $this->info("  {$setting->key}: dipulihkan");
            $diperbaiki++;
        }

        $this->newLine();
        $this->line($kering
            ? "{$diperbaiki} pengaturan perlu dipulihkan. Jalankan tanpa --dry-run untuk memperbaikinya."
            : "{$diperbaiki} pengaturan dipulihkan.");

        return self::SUCCESS;
    }

    /**
     * Berapa kali nilainya harus didekripsi sampai bukan blob lagi.
     */
    private function hitungLapis(string $nilai): int
    {
        $lapis = 0;

        for ($i = 0; $i < self::MAKS_LAPIS; $i++) {
            try {
                $nilai = Crypt::decryptString($nilai);
                $lapis++;
            } catch (DecryptException) {
                break;
            }
        }

        return $lapis;
    }

    private function kupas(string $nilai): ?string
    {
        for ($i = 0; $i < self::MAKS_LAPIS; $i++) {
            try {
                $nilai = Crypt::decryptString($nilai);
            } catch (DecryptException) {
                return $i === 0 ? null : $nilai;
            }
        }

        return null;
    }
}
