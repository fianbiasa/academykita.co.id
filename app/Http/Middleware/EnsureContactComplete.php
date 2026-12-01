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
 * Peserta lama diminta melengkapi kontaknya sekali.
 *
 * Nomor WhatsApp, kota, dan alamat baru menjadi wajib setelah ratusan
 * akun terlanjur dibuat tanpa ketiganya. Mewajibkannya hanya pada
 * pendaftar baru akan meninggalkan data yang bolong selamanya di layar
 * staf; mengunci akun lama di luar sistem jelas tidak masuk akal.
 *
 * Jalan tengahnya: mereka tetap bisa masuk, tetapi diarahkan ke satu
 * halaman pengisian sebelum dapat menggunakan area pesertanya.
 *
 * Hanya peserta. Owner, Staf, dan Mentor tidak pernah mendaftar
 * pelatihan, sehingga kota dan alamatnya tidak dipakai di mana pun.
 */
class EnsureContactComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->role !== UserRole::Participant) {
            return $next($request);
        }

        if ($this->lengkap($user)) {
            return $next($request);
        }

        /*
         * Hanya area peserta yang dijaga.
         *
         * Dulu seluruh permintaan dialihkan, dan akibatnya peserta yang
         * mencoba membuka /admin menerima pengalihan ke halaman
         * pengisian alih-alih penolakan 403 — data kontak yang kosong
         * berubah menjadi penyamar kegagalan otorisasi. Halaman publik
         * pun ikut tertutup tanpa alasan.
         */
        if (! $request->routeIs('peserta.*')) {
            return $next($request);
        }

        /*
         * Halaman pengisiannya sendiri harus lolos, kalau tidak
         * pengalihannya berputar tanpa henti.
         */
        if ($request->routeIs('peserta.kontak.*')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return $next($request);
        }

        return redirect()->route('peserta.kontak.edit');
    }

    public static function lengkap(User $user): bool
    {
        $profile = $user->participantProfile;

        return filled($user->phone)
            && $profile !== null
            && filled($profile->city)
            && filled($profile->address);
    }
}
