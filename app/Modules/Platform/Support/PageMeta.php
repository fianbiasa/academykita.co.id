<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Support;

use Illuminate\Support\Facades\URL;

/**
 * Metadata SEO sebuah halaman publik.
 *
 * Dibangun di server dan dikirim sebagai prop biasa bernama `seo`, karena
 * dua pembaca membutuhkannya: template Blade merendernya ke dalam <head>
 * dokumen pertama, dan komponen Seo di sisi klien mengambil alih saat
 * navigasi SPA.
 *
 * Alasan Blade ikut merender: Inertia menulis tag <head> dari JavaScript,
 * sedangkan WhatsApp, Facebook, LinkedIn, dan X tidak menjalankan
 * JavaScript sama sekali. Tanpa versi server, setiap tautan yang dibagikan
 * tampil tanpa judul, deskripsi, maupun gambar. SSR Inertia menyelesaikan
 * ini juga, tetapi menuntut proses Node yang hidup terus di server —
 * tidak tersedia pada hosting bersama.
 *
 * Kembaliannya sengaja berupa array, bukan objek: Blade membaca prop yang
 * sama dari `$page['props']['seo']`, dan objek di sana akan memaksa
 * template ikut tahu kelas ini.
 */
final class PageMeta
{
    /**
     * Batas lunak deskripsi. Google memotong cuplikan sekitar angka ini;
     * lebih panjang tidak merugikan, hanya tidak terbaca.
     */
    public const DESCRIPTION_LIMIT = 160;

    /**
     * @param  string|null  $title  Judul halaman tanpa nama situs. Null memakai judul situs apa adanya.
     * @param  array<string, string>  $breadcrumbs  Label => URL, tanpa Beranda — itu ditambahkan sendiri.
     * @param  array<int|string, mixed>  $schema  Satu objek schema.org, atau daftar objek.
     * @param  string|null  $robots  Isi meta robots, misal 'noindex, nofollow'. Null berarti tanpa tag.
     * @return array<string, mixed>
     */
    public static function make(
        ?string $title = null,
        ?string $description = null,
        ?string $image = null,
        string $type = 'website',
        ?string $url = null,
        array $schema = [],
        array $breadcrumbs = [],
        ?string $robots = null,
    ): array {
        $siteName = self::setting('company.short_name') ?? (string) config('app.name');

        return [
            'title' => $title === null
                ? (self::setting('seo.title') ?? $siteName)
                : "{$title} — {$siteName}",
            'description' => self::trim($description ?? self::setting('seo.description')),
            'image' => self::imageUrl($image),
            'type' => $type,
            // Canonical dibangun dari route, bukan dari window.location:
            // alamat peramban membawa query string, sehingga tautan
            // ber-?utm_source menghasilkan canonical yang justru
            // melestarikan parameter pelacakan.
            'url' => $url ?? URL::current(),
            'siteName' => $siteName,
            'robots' => $robots,
            'schema' => self::schemas($schema, $breadcrumbs),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $schema
     * @param  array<string, string>  $breadcrumbs
     * @return list<array<string, mixed>>
     */
    private static function schemas(array $schema, array $breadcrumbs): array
    {
        // Satu objek dikenali dari kuncinya yang bukan angka.
        $list = $schema === [] || array_is_list($schema) ? $schema : [$schema];

        /** @var list<array<string, mixed>> $list */
        $list = array_values(array_filter($list, 'is_array'));

        if ($breadcrumbs !== []) {
            $list[] = self::breadcrumbList($breadcrumbs);
        }

        return $list;
    }

    /**
     * @param  array<string, string>  $breadcrumbs
     * @return array<string, mixed>
     */
    private static function breadcrumbList(array $breadcrumbs): array
    {
        $trail = ['Beranda' => route('home')] + $breadcrumbs;
        $items = [];
        $position = 1;

        foreach ($trail as $name => $item) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $name,
                'item' => $item,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * Gambar pratinjau tautan, selalu sebagai URL mutlak.
     *
     * Jatuh ke gambar bawaan situs bila halamannya tidak punya gambar
     * sendiri. Tanpa itu, SELURUH halaman terbit tanpa og:image — dan
     * tautan yang dibagikan di WhatsApp, kanal utama penyebaran di
     * Indonesia, tampil sebagai baris teks polos tanpa gambar.
     *
     * Gambar bawaannya dapat diganti lewat pengaturan `seo.og_image`
     * tanpa menyentuh kode, begitu aset 1200×630 resmi tersedia
     * (hambatan #6).
     *
     * Terbuka untuk umum karena structured data membutuhkan URL yang
     * sama: schema.org/Event menuntut `image` mutlak, dan menyalin
     * aturan cadangannya ke controller akan membuat og:image dan JSON-LD
     * menyimpang begitu salah satunya berubah.
     */
    public static function imageUrl(?string $image): ?string
    {
        $image = $image === null || $image === ''
            ? self::setting('seo.og_image')
            : $image;

        if ($image === null || $image === '') {
            return null;
        }

        return str_starts_with($image, 'http') ? $image : URL::to($image);
    }

    private static function trim(?string $description): ?string
    {
        if ($description === null || $description === '') {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? '');

        return $clean === '' ? null : mb_substr($clean, 0, self::DESCRIPTION_LIMIT);
    }

    private static function setting(string $key): ?string
    {
        $value = setting($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
