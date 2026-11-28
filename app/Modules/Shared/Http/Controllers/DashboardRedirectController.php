<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Satu pintu `/dashboard` yang mengantar pengguna ke area sesuai perannya.
 *
 * Fortify dan beberapa alur bawaan mengarahkan ke `/dashboard` setelah login,
 * sehingga route ini harus selalu ada dan tidak boleh bergantung pada peran.
 */
class DashboardRedirectController
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role->dashboardRoute());
    }
}
