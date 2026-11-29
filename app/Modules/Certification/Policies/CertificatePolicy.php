<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Policies;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return $this->viewAny($user) || $certificate->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Pencabutan khusus Owner.
     *
     * Sertifikat yang dicabut tidak dapat diterbitkan ulang dengan nomor
     * yang sama, dan nomor itu sudah beredar di tangan pemegangnya serta
     * pada laporan ke LSP. Keputusannya terlalu berat untuk staf harian.
     */
    public function revoke(User $user, Certificate $certificate): bool
    {
        return $user->isOwner();
    }

    /**
     * Mengunduh berkas PDF-nya.
     */
    public function download(User $user, Certificate $certificate): bool
    {
        return $this->view($user, $certificate);
    }
}
