<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Services;

use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Kode sekali pakai yang dikirim lewat WhatsApp.
 *
 * Pilihan KEDUA di layar dua faktor, bukan pengganti aplikasi
 * authenticator. Keduanya saling menjadi cadangan: ketika WhatsApp
 * bermasalah, authenticator tetap bisa dipakai, dan sebaliknya.
 *
 * Kodenya disimpan TERCETAK, bukan apa adanya. Tembolok produksi
 * berbagi tempat dengan hal lain dan isinya dapat terbaca; kode masuk
 * yang tersimpan polos di sana sama saja dengan menuliskan sandi di
 * dinding.
 */
class KodeMasukWhatsApp
{
    /** Lima menit: cukup untuk membuka WhatsApp, tidak cukup untuk dicuri. */
    public const BERLAKU_DETIK = 300;

    /**
     * Tiga kali salah lalu kodenya hangus.
     *
     * Tanpa ini, enam digit dapat ditebak habis oleh siapa pun yang
     * sudah tahu sandinya — dan yang punya sandi tetapi bukan pemilik
     * nomor itulah justru orang yang dihadang dua faktor.
     */
    public const MAKS_SALAH = 3;

    public function terbitkan(User $user): string
    {
        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->kunci($user), [
            'hash' => Hash::make($kode),
            'salah' => 0,
        ], self::BERLAKU_DETIK);

        return $kode;
    }

    /**
     * Sekali pakai: kode yang benar langsung dihapus, sehingga ia tidak
     * dapat dipakai ulang bila pesannya sempat terbaca orang lain.
     */
    public function cocok(User $user, string $kode): bool
    {
        $tersimpan = Cache::get($this->kunci($user));

        if (! is_array($tersimpan)) {
            return false;
        }

        if (! Hash::check($kode, (string) $tersimpan['hash'])) {
            $salah = (int) $tersimpan['salah'] + 1;

            if ($salah >= self::MAKS_SALAH) {
                $this->hapus($user);
            } else {
                Cache::put(
                    $this->kunci($user),
                    ['hash' => $tersimpan['hash'], 'salah' => $salah],
                    self::BERLAKU_DETIK,
                );
            }

            return false;
        }

        $this->hapus($user);

        return true;
    }

    public function hapus(User $user): void
    {
        Cache::forget($this->kunci($user));
    }

    private function kunci(User $user): string
    {
        return "wa-otp:{$user->getKey()}";
    }
}
