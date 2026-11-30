<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Policies;

use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

class EventRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    /*
     * Sengaja tidak ada view() maupun cancel() di sini.
     *
     * E-tiket dibuka tanpa login — sebagian pendaftar adalah tamu tanpa
     * akun — dan yang menjaganya adalah kode tiket acak 16 karakter
     * beserta batas lajunya, bukan Policy. Pembatalan hanya dilakukan
     * staf lewat RegistrantController, yang memakai viewAny(). Metode
     * yang tidak pernah dipanggil hanya membuat pembaca berikutnya
     * mengira ada penjagaan per-baris yang sebenarnya tidak ada.
     */
}
