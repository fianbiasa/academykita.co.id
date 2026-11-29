<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Policies;

use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

/**
 * Mentor hanya menyentuh batch yang benar-benar ditugaskan kepadanya.
 *
 * Tanpa penjagaan ini, menebak id batch cukup untuk melihat daftar peserta
 * batch lain — termasuk nama dan kontaknya — dan mencatatkan kehadiran
 * atas nama mentor yang sebenarnya.
 */
class BatchPolicy
{
    public function view(User $user, Batch $batch): bool
    {
        return $this->isStaff($user) || $this->teaches($user, $batch);
    }

    /**
     * Mencatat kehadiran, mengunggah materi, mengisi agenda sesi.
     */
    public function manage(User $user, Batch $batch): bool
    {
        return $this->isStaff($user) || $this->teaches($user, $batch);
    }

    private function teaches(User $user, Batch $batch): bool
    {
        return $batch->mentors()->whereKey($user->getKey())->exists();
    }

    private function isStaff(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }
}
