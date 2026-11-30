<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Policies;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

/**
 * Akun afiliat dibuat dan dikelola staf — programnya khusus undangan,
 * tidak ada pendaftaran publik. Afiliat hanya boleh melihat profilnya
 * sendiri, dan hanya mengubah rekening serta NPWP-nya; tarif komisi dan
 * status keaktifan bukan haknya.
 */
class AffiliatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    public function view(User $user, Affiliate $affiliate): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff)
            || $affiliate->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    public function update(User $user, Affiliate $affiliate): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    /**
     * Mengubah rekening dan NPWP: hak pemiliknya sendiri, bukan staf.
     * Staf yang mengetikkan nomor rekening orang lain adalah jalan
     * tercepat menuju transfer ke rekening yang salah.
     */
    public function updateBankDetails(User $user, Affiliate $affiliate): bool
    {
        return $affiliate->user_id === $user->id;
    }

    /**
     * Tarif komisi hanya Owner. Ini keputusan komersial, bukan
     * administrasi harian.
     */
    public function setRate(User $user): bool
    {
        return $user->hasRole(UserRole::Owner);
    }
}
