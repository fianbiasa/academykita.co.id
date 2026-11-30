<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Direktori repositori tidak boleh menaungi route.
 *
 * Hosting produksi menyajikan AKAR PROYEK sebagai document root, bukan
 * `public/`. Akibatnya setiap direktori di akar repositori ikut terlihat
 * Apache — dan ketika namanya sama dengan segmen pertama sebuah route,
 * Apache memenangkan direktorinya.
 *
 * Itu benar-benar terjadi pada `/docs`. Panduan area kerja lolos seluruh
 * tes, lolos integrasi berkelanjutan, dan tetap tidak dapat dibuka di
 * produksi: Apache menemukan direktori `docs/` berisi dokumen internal,
 * menambahkan garis miring, lalu melemparkannya ke `/public/docs`.
 * Gejalanya bukan galat melainkan pengalihan yang membingungkan, dan
 * tidak ada satu pun tes lokal yang dapat melihatnya — di mesin
 * pengembang, document root-nya `public/`.
 *
 * Direktori itu kini bernama `dokumentasi/`. Tes ini menjaga agar
 * tabrakan berikutnya ketahuan sebelum terkirim.
 */
class AkarWebTest extends TestCase
{
    /**
     * Tidak ikut diperiksa.
     *
     * `node_modules`, `vendor`, dan `public` bukan milik proyek dan tidak
     * ada route yang akan memakai namanya.
     *
     * `storage` adalah tabrakan yang SUDAH terjadi dan sudah ditangani.
     * Direktorinya milik Laravel dan route `storage.local` juga milik
     * Laravel — keduanya titik tetap yang tidak dapat diganti nama.
     * Di produksi, tabrakan itu membuat seluruh berkas unggahan dibalas
     * 403 oleh server. Jalan keluarnya bukan mengganti nama melainkan
     * memindahkan awalan alamat media ke `/media`, dan itulah yang
     * dijaga AlamatMediaTest.
     *
     * @var list<string>
     */
    private const DIABAIKAN = ['node_modules', 'vendor', 'public', 'storage'];

    #[Test]
    public function tidak_ada_direktori_akar_yang_senama_dengan_segmen_route(): void
    {
        $direktori = [];

        foreach ((array) glob(base_path('*'), GLOB_ONLYDIR) as $path) {
            $nama = basename((string) $path);

            if (! in_array($nama, self::DIABAIKAN, true)) {
                $direktori[] = $nama;
            }
        }

        $tabrakan = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var RouteDefinition $route */
            $segmen = explode('/', trim($route->uri(), '/'))[0];

            if ($segmen === '' || str_contains($segmen, '{')) {
                continue;
            }

            if (in_array($segmen, $direktori, true)) {
                $tabrakan[$segmen] = $segmen;
            }
        }

        $this->assertSame([], array_values($tabrakan), sprintf(
            "Direktori di akar repositori bernama sama dengan segmen pertama sebuah route: %s.\n"
            .'Di produksi, Apache menyajikan direktorinya dan route itu tidak akan pernah '
            .'terbuka. Ganti nama direktorinya, bukan route-nya.',
            implode(', ', $tabrakan),
        ));
    }
}
