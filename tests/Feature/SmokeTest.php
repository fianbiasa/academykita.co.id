<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Setiap halaman tanpa parameter harus dapat dirender.
 *
 * Tes ini menelusuri daftar route, bukan daftar yang ditulis tangan,
 * sehingga halaman baru ikut terjaga tanpa siapa pun perlu ingat
 * menambahkannya. Yang ditangkapnya adalah kerusakan yang tidak terlihat
 * dari tes fitur: berkas React yang belum ikut build, prop yang tidak
 * pernah dikirim controller, kueri yang salah pada data kosong.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Route yang bukan halaman, atau yang memang tidak mengembalikan 2xx.
     *
     * @var list<string>
     */
    private const SKIPPED = [
        'up',
        'sitemap.xml',
        'blog/feed',
        '.well-known/passkey-endpoints',
        'storage/{path}',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        /*
         * Diisi data contoh, bukan dibiarkan kosong. Halaman daftar yang
         * tidak punya baris tidak pernah menjalankan perulangannya, dan
         * kueri N+1 di dalamnya tidak akan pernah terlihat.
         */
        $this->seed(DatabaseSeeder::class);
    }

    #[Test]
    public function setiap_halaman_tanpa_parameter_dapat_dirender(): void
    {
        $pages = $this->pageRoutes();

        /*
         * Tes yang menelusuri daftar dapat lolos karena daftarnya kosong.
         * Ambang ini membuat kegagalan menemukan route terbaca sebagai
         * kegagalan, bukan sebagai keberhasilan.
         */
        $this->assertGreaterThan(40, count($pages), 'Daftar route halaman tiba-tiba menyusut.');

        // Tanpa baris, halaman daftar tidak pernah menjalankan
        // perulangannya dan tes ini hanya memeriksa halaman kosong.
        $this->assertGreaterThan(0, TrainingScheme::count(), 'Data contoh tidak tersemai.');

        $failures = [];

        foreach ($pages as $uri => $role) {
            $user = $role === null ? null : User::factory()->state(['role' => $role])->create();

            $response = $user === null
                ? $this->get('/'.ltrim($uri, '/'))
                : $this->actingAs($user)->get('/'.ltrim($uri, '/'));

            if ($response->getStatusCode() >= 500) {
                $failures[] = sprintf(
                    '/%s (%s) -> %d',
                    $uri,
                    $role?->value ?? 'tamu',
                    $response->getStatusCode(),
                );
            }
        }

        $this->assertSame([], $failures, "Halaman berikut gagal dirender:\n".implode("\n", $failures));
    }

    /**
     * Route halaman beserta peran yang diperlukan untuk membukanya.
     *
     * @return array<string, UserRole|null>
     */
    private function pageRoutes(): array
    {
        $routes = [];

        /** @var RoutingRoute $route */
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }

            if (str_contains($uri, '{') || in_array($uri, self::SKIPPED, true)) {
                continue;
            }

            $middleware = $route->gatherMiddleware();

            // Route bertanda tangan tidak dapat dipanggil langsung.
            if (in_array('signed', $middleware, true)) {
                continue;
            }

            $routes[$uri] = $this->roleFor($middleware);
        }

        return $routes;
    }

    /**
     * @param  list<mixed>  $middleware
     */
    private function roleFor(array $middleware): ?UserRole
    {
        foreach ($middleware as $item) {
            if (! is_string($item) || ! str_starts_with($item, 'role:')) {
                continue;
            }

            // Peran pertama yang disebut sudah cukup untuk membukanya.
            return UserRole::from(explode(',', substr($item, 5))[0]);
        }

        return in_array('auth', $middleware, true) ? UserRole::Owner : null;
    }
}
