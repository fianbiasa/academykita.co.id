<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Policies;

use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

/**
 * Penjaga akses berkas pribadi peserta.
 *
 * Berkas ini memuat NIK, pindaian KTP, dan ijazah. Kebocoran satu berkas
 * sudah cukup untuk pencurian identitas, jadi aturannya sesempit mungkin:
 * hanya pemiliknya dan staf lembaga.
 */
class EnrollmentDocumentPolicy
{
    public function view(User $user, EnrollmentDocument $document): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $document->enrollment->user_id === $user->getKey();
    }

    public function review(User $user, EnrollmentDocument $document): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Peserta hanya boleh menghapus berkas yang belum disetujui. Berkas yang
     * sudah disetujui adalah bagian dari dokumen pendaftaran yang disepakati.
     */
    public function delete(User $user, EnrollmentDocument $document): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $document->enrollment->user_id === $user->getKey()
            && $document->status !== ReviewStatus::Approved;
    }

    private function isStaff(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }
}
