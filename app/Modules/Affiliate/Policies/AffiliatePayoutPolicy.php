<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Policies;

use App\Modules\Affiliate\Models\AffiliatePayout;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

class AffiliatePayoutPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    public function view(User $user, AffiliatePayout $payout): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff)
            || $payout->affiliate?->user_id === $user->id;
    }

    /**
     * Menyetujui dan menandai lunas adalah pengeluaran uang. Hanya Owner.
     */
    public function process(User $user): bool
    {
        return $user->hasRole(UserRole::Owner);
    }
}
