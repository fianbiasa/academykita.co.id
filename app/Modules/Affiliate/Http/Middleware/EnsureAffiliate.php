<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Middleware;

use App\Modules\Affiliate\Models\Affiliate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga area afiliat.
 *
 * Aksesnya ditentukan oleh ADANYA profil afiliat, bukan oleh peran:
 * `users.role` hanya menampung satu nilai, dan memaksa afiliasi menjadi
 * peran berarti seorang mentor yang juga merujuk harus kehilangan akses
 * mentornya.
 *
 * Afiliat yang ditangguhkan tetap boleh masuk. Ia harus dapat melihat
 * komisi lamanya dan mengajukan pencairan atas uang yang sudah menjadi
 * haknya — penangguhan menghentikan rujukan baru, bukan menyita saldo.
 */
class EnsureAffiliate
{
    public function handle(Request $request, Closure $next): Response
    {
        $affiliate = Affiliate::query()
            ->where('user_id', $request->user()?->id)
            ->first();

        abort_if($affiliate === null, 403, 'Akun Anda bukan akun afiliat.');

        $request->attributes->set('affiliate', $affiliate);

        return $next($request);
    }
}
