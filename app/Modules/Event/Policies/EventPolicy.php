<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Policies;

use App\Modules\Event\Models\Event;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Event $event): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Event yang sudah punya pendaftar tidak boleh dihapus.
     *
     * Penghapusannya lunak, tetapi tetap melenyapkan acara dari daftar
     * beserta seluruh tiket yang sudah beredar. Staf yang ingin
     * membatalkan acara mengubah statusnya menjadi "Dibatalkan" —
     * pemegang tiket perlu menemukan alasannya, bukan 404.
     */
    public function delete(User $user, Event $event): bool
    {
        return $this->viewAny($user) && ! $event->registrations()->exists();
    }

    /**
     * Mencatat kehadiran di lokasi.
     *
     * Mentor ikut diizinkan: merekalah yang memegang meja registrasi saat
     * acara berlangsung, dan memaksa staf kantor hadir di setiap seminar
     * hanya untuk memindai QR tidak masuk akal.
     */
    public function checkIn(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Staff, UserRole::Mentor);
    }
}
