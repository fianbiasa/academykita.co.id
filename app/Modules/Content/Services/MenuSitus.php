<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Services;

use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\MenuLink;
use App\Modules\Platform\Enums\SupportedLocale;
use Illuminate\Support\Facades\Cache;

/**
 * Susunan menu situs publik, siap dikirim ke peramban.
 *
 * Dibaca pada SETIAP halaman publik, karena itu disimpan di cache dan
 * bukan dikueri ulang setiap permintaan. Dikosongkan secara tegas pada
 * setiap penulisan di halaman admin — menu yang baru diatur harus
 * langsung terlihat, bukan setelah masa berlaku cache habis.
 */
class MenuSitus
{
    private const AWALAN_CACHE = 'menu.situs.';

    /**
     * @return array<string, list<array{id: int, label: string, href: string}>>
     */
    public function untukLokal(SupportedLocale $locale): array
    {
        return Cache::rememberForever(
            self::AWALAN_CACHE.$locale->value,
            fn (): array => $this->susun($locale),
        );
    }

    public function kosongkanCache(): void
    {
        foreach (SupportedLocale::cases() as $locale) {
            Cache::forget(self::AWALAN_CACHE.$locale->value);
        }
    }

    /**
     * @return array<string, list<array{id: int, label: string, href: string}>>
     */
    private function susun(SupportedLocale $locale): array
    {
        $tautan = MenuLink::visible()->with('page:id,slug')->get();
        $hasil = [];

        foreach (MenuLocation::cases() as $tempat) {
            $hasil[$this->kunciKlien($tempat)] = $tautan
                ->where('location', $tempat)
                ->map(function (MenuLink $link) use ($locale): ?array {
                    $tujuan = $link->target();

                    /*
                     * Tautan tanpa tujuan dibuang di sini, diam-diam.
                     *
                     * Halaman yang ditunjuk dapat dihapus, dan nama
                     * route yang tersimpan dapat lenyap saat route-nya
                     * dibuang dari kode. Dibiarkan lolos, `route()`
                     * atas nama yang tidak terdaftar melempar
                     * pengecualian — dan menu ini dirender di SETIAP
                     * halaman publik, sehingga satu tautan rusak
                     * merobohkan seluruh situs, bukan satu halaman.
                     */
                    if ($tujuan === null) {
                        return null;
                    }

                    return [
                        'id' => (int) $link->getKey(),
                        'label' => $link->resolvedLabel($locale),
                        'href' => $tujuan,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        return $hasil;
    }

    private function kunciKlien(MenuLocation $tempat): string
    {
        return match ($tempat) {
            MenuLocation::Primary => 'primary',
            MenuLocation::FooterQuick => 'footerQuick',
            MenuLocation::FooterInfo => 'footerInfo',
        };
    }
}
