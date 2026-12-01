<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Menandai kunci API WaSend sebagai rahasia, dan mengenkripsi yang
 * terlanjur tersimpan polos.
 *
 * `SettingStore::set()` hanya mengenkripsi bila barisnya SUDAH bertanda
 * rahasia. Kunci kirim.id dan Duitku lolos dari jebakan itu karena
 * penyemai membuat barisnya lebih dulu; kunci WaSend adalah kunci baru,
 * barisnya lahir saat Owner menyimpannya — dengan `is_secret = false`.
 *
 * Akibatnya kunci API itu tersimpan polos di basis data produksi, dan
 * ikut terkirim ke peramban pada halaman Pengaturan Sistem. Tidak ada
 * satu pun gejala; yang terlihat hanyalah tombol uji yang tetap mati.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const KUNCI = [
        'integration.wasend.api_key',
    ];

    public function up(): void
    {
        foreach (self::KUNCI as $kunci) {
            $baris = DB::table('settings')->where('key', $kunci)->first();

            if ($baris === null) {
                continue;
            }

            $nilai = (string) ($baris->value ?? '');

            /*
             * Nilai yang sudah terenkripsi dibiarkan. Mengenkripsinya
             * lagi justru melahirkan kerusakan yang sama seperti yang
             * sedang diperbaiki di tempat lain.
             */
            if ($nilai !== '' && ! $this->sudahTerenkripsi($nilai)) {
                $nilai = Crypt::encryptString($nilai);
            }

            DB::table('settings')->where('key', $kunci)->update([
                'is_secret' => true,
                'value' => $nilai === '' ? null : $nilai,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak dibalik dengan sengaja: mengembalikan kunci API ke
        // keadaan polos bukan pemulihan, melainkan kemunduran keamanan.
    }

    private function sudahTerenkripsi(string $nilai): bool
    {
        try {
            Crypt::decryptString($nilai);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
