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
 * Menjaga agar tidak ada route satu segmen yang terdaftar setelah
 * catch-all `{page}` milik Content.
 *
 * `Content/Routes/web.php` menangkap satu segmen apa pun di akar situs.
 * Route satu segmen yang didaftarkan SESUDAHNYA tidak pernah dipanggil:
 * permintaannya ditelan lebih dulu dan dijawab 404 "halaman statis tidak
 * ditemukan", bukan dijawab controller-nya.
 *
 * Kegagalan itu tidak terlihat dari `route:list` — route-nya tetap
 * terdaftar dan `route()` tetap menghasilkan alamat yang benar. Yang
 * berubah hanyalah siapa yang menjawab.
 *
 * Diperiksa pada daftar route yang SUDAH terbentuk, bukan pada nama
 * berkasnya. Versi pertama tes ini mencari `Routes/web.php` di tiap
 * modul dan lolos begitu saja ketika modul Affiliate ternyata menaruh
 * route akarnya di `Routes/affiliate.php`.
 */
class ModuleRouteOrderTest extends TestCase
{
    #[Test]
    public function tidak_ada_route_satu_segmen_setelah_catch_all_halaman(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $catchAll = $routes->search(
            fn (RouteDefinition $route): bool => $route->getName() === 'pages.show',
        );

        $this->assertIsInt($catchAll, 'Route catch-all halaman statis tidak ditemukan.');

        $tertelan = $routes
            ->slice($catchAll + 1)
            ->filter(fn (RouteDefinition $route): bool => in_array('GET', $route->methods(), true))
            ->map(fn (RouteDefinition $route): string => trim($route->uri(), '/'))
            ->reject(fn (string $uri): bool => str_contains($uri, '/') || $uri === '' || $uri === '{page}')
            ->values()
            ->all();

        $this->assertSame([], $tertelan, sprintf(
            'Route satu segmen berikut terdaftar setelah catch-all {page} dan tidak akan '
            .'pernah dipanggil: /%s. Daftarkan modulnya sebelum Content di '
            .'ModuleServiceProvider::MODULES.',
            implode(', /', $tertelan),
        ));
    }
}
