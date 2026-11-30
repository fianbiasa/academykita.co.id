<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Policies;

use App\Modules\Event\Models\EventRegistration;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

class EventRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    /**
     * Melihat e-tiket.
     *
     * Pendaftaran tamu tidak punya user_id sama sekali; tiketnya dibuka
     * lewat kode tiket pada tautan e-mail, bukan lewat akun. Di sini yang
     * diperiksa hanya pemilik akun dan staf.
     */
    public function view(User $user, EventRegistration $registration): bool
    {
        return $this->viewAny($user) || $registration->user_id === $user->getKey();
    }

    public function cancel(User $user, EventRegistration $registration): bool
    {
        return $this->view($user, $registration);
    }
}
