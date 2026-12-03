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
     * @return array<string, list<array{id: int, label: string, href: string|null, children: list<array{id: int, label: string, href: string}>}>>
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
     * @return array<string, list<array{id: int, label: string, href: string|null, children: list<array{id: int, label: string, href: string}>}>>
     */
    private function susun(SupportedLocale $locale): array
    {
        $tautan = MenuLink::visible()->with('page:id,slug')->get();
        $hasil = [];

        foreach (MenuLocation::cases() as $tempat) {
            $diTempat = $tautan->where('location', $tempat);

            /*
             * Anak dikelompokkan menurut induknya lebih dulu, lalu
             * hanya ditempelkan pada induk yang benar-benar ada di
             * daftar ini. Anak dari induk yang disembunyikan karena itu
             * ikut hilang dengan sendirinya — bukan naik ke baris menu
             * utama, tempat staf tidak pernah menaruhnya.
             */
            $anak = $diTempat->whereNotNull('parent_id')->groupBy('parent_id');

            $hasil[$this->kunciKlien($tempat)] = array_values($diTempat
                ->whereNull('parent_id')
                ->map(function (MenuLink $link) use ($locale, $anak): ?array {
                    $isi = array_values($anak
                        ->get($link->getKey(), collect())
                        ->map(fn (MenuLink $satu): ?array => $this->jadikanItem($satu, $locale))
                        ->filter()
                        ->all());

                    $tujuan = $link->target();

                    /*
                     * Induk yang tujuannya lenyap tetapi masih
                     * menaungi tautan yang sehat bertahan sebagai
                     * kepala kelompok tanpa tautan — `href` null.
                     * Dibuang utuh, satu nama route yang dihapus dari
                     * kode akan menyembunyikan seluruh isi submenunya
                     * sekaligus, dan tidak ada satu pun tanda di situs
                     * yang memberi tahu bahwa mereka pernah ada.
                     */
                    if ($tujuan === null && $isi === []) {
                        return null;
                    }

                    return [
                        'id' => (int) $link->getKey(),
                        'label' => $link->resolvedLabel($locale),
                        'href' => $tujuan,
                        'children' => $isi,
                    ];
                })
                ->filter()
                ->all());
        }

        return $hasil;
    }

    /**
     * Satu tautan siap pakai, atau null bila tujuannya tidak dapat dibuka.
     *
     * Halaman yang ditunjuk dapat dihapus, dan nama route yang
     * tersimpan dapat lenyap saat route-nya dibuang dari kode.
     * Dibiarkan lolos, `route()` atas nama yang tidak terdaftar
     * melempar pengecualian — dan menu ini dirender di SETIAP halaman
     * publik, sehingga satu tautan rusak merobohkan seluruh situs,
     * bukan satu halaman.
     *
     * @return array{id: int, label: string, href: string}|null
     */
    private function jadikanItem(MenuLink $link, SupportedLocale $locale): ?array
    {
        $tujuan = $link->target();

        if ($tujuan === null) {
            return null;
        }

        return [
            'id' => (int) $link->getKey(),
            'label' => $link->resolvedLabel($locale),
            'href' => $tujuan,
        ];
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
