<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Policies;

use App\Modules\Certification\Models\Assessment;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

/**
 * Yang boleh menetapkan hasil asesmen hanyalah asesor berlisensi.
 *
 * Penjagaan ini hanya menyangkut lisensinya. Pembatasan "batch yang
 * ditugaskan kepadanya" berada di controller area mentor: pemeriksaan itu
 * menyentuh Scheduling, dan Certification tidak boleh mengimpornya.
 */
class AssessmentPolicy
{
    public function record(User $user, Assessment $assessment): bool
    {
        if (! $user->hasRole(UserRole::Mentor)) {
            return false;
        }

        return (bool) $user->mentorProfile?->is_assessor;
    }

    /**
     * Peserta boleh melihat hasil asesmennya sendiri.
     */
    public function view(User $user, Assessment $assessment): bool
    {
        if ($this->record($user, $assessment)) {
            return true;
        }

        if ($user->hasRole(UserRole::Owner, UserRole::Staff)) {
            return true;
        }

        return $assessment->enrollment?->user_id === $user->getKey();
    }
}
