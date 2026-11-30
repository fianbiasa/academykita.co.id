<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Middleware;

use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mewajibkan autentikasi dua faktor bagi Owner dan Staf.
 *
 * Akun merekalah yang dapat melunasi tagihan, mencabut sertifikat,
 * membaca berkas identitas peserta, dan mengubah peran akun lain. Satu
 * kata sandi yang bocor sudah cukup untuk semua itu.
 *
 * Peserta dan mentor tidak diwajibkan: memaksa seluruh peserta memasang
 * aplikasi autentikator akan menghalangi mereka mengikuti pelatihan yang
 * sudah dibayar, dan akun mereka tidak memegang kewenangan setara.
 */
class RequireTwoFactorForStaff
{
    /**
     * Halaman yang tetap boleh dibuka tanpa 2FA aktif.
     *
     * Tanpa pengecualian ini, pengguna terkunci di luar halaman yang
     * justru dipakai memasang 2FA-nya — dan tidak punya jalan keluar
     * selain lewat basis data.
     *
     * @var list<string>
     */
    private const ALLOWED = [
        'settings/security',
        'settings/security/*',
        'user/two-factor-authentication',
        'user/confirmed-two-factor-authentication',
        'user/two-factor-qr-code',
        'user/two-factor-secret-key',
        'user/two-factor-recovery-codes',
        'user/confirm-password',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasRole(UserRole::Owner, UserRole::Staff)) {
            return $next($request);
        }

        if ($user->two_factor_confirmed_at !== null || $request->is(...self::ALLOWED)) {
            return $next($request);
        }

        /*
         * Hanya area kerja yang dipaksa, dikenali dari middleware `role`
         * pada route-nya — bukan dari daftar path yang harus dirawat
         * tangan dan pasti ketinggalan. Owner tetap boleh membuka
         * halaman publik: situsnya memang untuk umum, dan melemparnya
         * dari beranda tidak menambah keamanan apa pun.
         */
        if (! $this->isWorkspaceRoute($request)) {
            return $next($request);
        }

        return redirect()
            ->route('security.edit')
            ->with('error', 'Akun staf wajib mengaktifkan autentikasi dua faktor sebelum membuka area kerja.');
    }

    /**
     * Route area kerja selalu dijaga middleware `role`.
     */
    private function isWorkspaceRoute(Request $request): bool
    {
        $route = $request->route();

        if ($route === null) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'role')) {
                return true;
            }
        }

        return false;
    }
}
