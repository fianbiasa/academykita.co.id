<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Middleware;

use App\Modules\Shared\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menggantikan middleware `verified` bawaan Laravel.
 *
 * Bawaannya hanya mengenal satu bukti: tautan email. Peserta kini
 * membuktikan kontaknya lewat kode WhatsApp saat mendaftar — di halaman
 * yang sama, tanpa keluar membuka inbox, dan tanpa bergantung pada
 * pengiriman email yang pernah macet berjam-jam. Tanpa penggantian ini,
 * peserta yang nomornya sudah terbukti tetap dihadang di 195 rute.
 *
 * Dipasang sebagai alias `verified` di bootstrap/app.php, bukan ditempel
 * satu per satu: menambahkannya pada tiap rute berarti satu rute yang
 * terlewat menjadi lubang yang tidak terlihat.
 */
class PastikanAkunTerverifikasi
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->sudahTerverifikasi()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Akun Anda belum terverifikasi.');
        }

        return redirect()->route('verification.notice');
    }
}
