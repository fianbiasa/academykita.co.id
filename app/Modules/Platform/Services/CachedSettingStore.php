<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Pengaturan dibaca hampir di setiap permintaan (nama lembaga, kontak,
 * footer), sehingga seluruh tabel di-cache sebagai satu entri.
 *
 * Pengaturan rahasia DIKECUALIKAN dari cache, apa pun driver yang dipakai.
 * Cache adalah penyimpanan bersama yang isinya tidak terenkripsi: tabel
 * `cache` dapat dibaca siapa pun yang punya akses basis data, dan satu
 * instans Redis kerap dipakai beberapa aplikasi sekaligus. Menaruh kunci API
 * yang sudah didekripsi di sana sama saja membatalkan enkripsinya.
 *
 * Rahasia dibaca langsung dari tabel saat dibutuhkan — jarang, hanya ketika
 * memanggil layanan luar.
 */
class CachedSettingStore implements SettingStore
{
    private const CACHE_KEY = 'platform.settings';

    private const SECRET_KEYS_CACHE = 'platform.settings.secret_keys';

    public function get(string $key, mixed $default = null): mixed
    {
        if (in_array($key, $this->secretKeys(), true)) {
            return $this->readSecret($key) ?? $default;
        }

        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $setting = Setting::firstOrNew(['key' => $key]);

        $setting->group ??= str_contains($key, '.') ? Str::before($key, '.') : 'general';

        /*
         * Kolom `type` tidak boleh kosong. Baris yang sudah ada selalu
         * punya tipe dari penyemai, tetapi kunci yang baru pertama kali
         * disimpan belum — dan tanpa nilai bawaan di sini, menyimpannya
         * gagal di tingkat basis data, bukan di validasi.
         */
        $setting->type ??= 'string';

        if ($setting->is_secret) {
            $setting->value = ($value === null || $value === '')
                ? null
                : Crypt::encryptString((string) $value);
        } else {
            $setting->value = is_array($value)
                ? json_encode($value, JSON_THROW_ON_ERROR)
                : (string) $value;
            $setting->type = is_array($value) ? 'json' : $setting->type;
        }

        $setting->save();

        $this->flush();
    }

    /**
     * Menyimpan nilai yang HARUS terenkripsi, apa pun keadaan barisnya.
     *
     * Tanpa metode ini, kunci API untuk integrasi BARU tersimpan polos:
     * `set()` hanya mengenkripsi bila barisnya sudah bertanda rahasia,
     * dan baris yang baru lahir belum. Kunci kirim.id dan Duitku luput
     * dari jebakan itu hanya karena penyemai membuat barisnya lebih
     * dulu — integrasi berikutnya tidak akan seberuntung itu.
     */
    public function setSecret(string $key, mixed $value): void
    {
        $setting = Setting::firstOrNew(['key' => $key]);

        $setting->group ??= str_contains($key, '.') ? Str::before($key, '.') : 'general';
        $setting->type ??= 'string';
        $setting->is_secret = true;

        $setting->value = ($value === null || $value === '')
            ? null
            : Crypt::encryptString((string) $value);

        $setting->save();

        $this->flush();
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        return array_filter(
            $this->all(),
            fn (string $key): bool => str_starts_with($key, $group.'.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::SECRET_KEYS_CACHE);
    }

    /**
     * Apakah sebuah rahasia sudah terisi, tanpa membaca nilainya.
     */
    public function hasSecret(string $key): bool
    {
        return Setting::where('key', $key)->where('is_secret', true)->value('value') !== null;
    }

    private function readSecret(string $key): mixed
    {
        $setting = Setting::where('key', $key)->first();

        return $setting?->castedValue();
    }

    /**
     * @return array<int, string>
     */
    private function secretKeys(): array
    {
        return Cache::rememberForever(
            self::SECRET_KEYS_CACHE,
            fn (): array => Setting::where('is_secret', true)->pluck('key')->values()->all(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function all(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::where('is_secret', false)
                ->get()
                ->mapWithKeys(fn (Setting $s): array => [$s->key => $s->castedValue()])
                ->all(),
        );
    }
}
