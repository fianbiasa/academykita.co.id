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
use Illuminate\Support\Str;

/**
 * Pengaturan dibaca hampir di setiap permintaan (nama lembaga, kontak, footer),
 * sehingga seluruh tabel di-cache sebagai satu entri dan dibuang saat ada perubahan.
 */
class CachedSettingStore implements SettingStore
{
    private const CACHE_KEY = 'platform.settings';

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $setting = Setting::firstOrNew(['key' => $key]);

        $setting->group ??= str_contains($key, '.') ? Str::before($key, '.') : 'general';
        $setting->value = is_array($value)
            ? json_encode($value, JSON_THROW_ON_ERROR)
            : (string) $value;
        $setting->type = is_array($value) ? 'json' : $setting->type;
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
    }

    /**
     * @return array<string, mixed>
     */
    private function all(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::all()
                ->mapWithKeys(fn (Setting $s): array => [$s->key => $s->castedValue()])
                ->all(),
        );
    }
}
