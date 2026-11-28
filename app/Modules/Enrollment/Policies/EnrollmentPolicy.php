<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Policies;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

class EnrollmentPolicy
{
    public function view(User $user, Enrollment $enrollment): bool
    {
        return $this->isStaff($user) || $enrollment->user_id === $user->getKey();
    }

    /**
     * Peserta hanya boleh mengunggah berkas untuk pendaftarannya sendiri,
     * dan hanya selama pendaftaran belum diverifikasi.
     */
    public function uploadDocument(User $user, Enrollment $enrollment): bool
    {
        if ($enrollment->user_id !== $user->getKey()) {
            return false;
        }

        return ! $enrollment->status->isFinal()
            && $enrollment->verified_at === null;
    }

    public function review(User $user, Enrollment $enrollment): bool
    {
        return $this->isStaff($user);
    }

    public function cancel(User $user, Enrollment $enrollment): bool
    {
        if ($enrollment->status->isFinal()) {
            return false;
        }

        return $this->isStaff($user) || $enrollment->user_id === $user->getKey();
    }

    private function isStaff(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }
}
