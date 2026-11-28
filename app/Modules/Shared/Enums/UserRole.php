<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';
    case Mentor = 'mentor';
    case Participant = 'participant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Staff => 'Staf',
            self::Mentor => 'Mentor',
            self::Participant => 'Peserta',
        };
    }

    /**
     * Prefiks URL area kerja peran ini.
     */
    public function areaPrefix(): string
    {
        return match ($this) {
            self::Owner, self::Staff => 'admin',
            self::Mentor => 'mentor',
            self::Participant => 'peserta',
        };
    }

    /**
     * Nama route dashboard peran ini.
     */
    public function dashboardRoute(): string
    {
        return "{$this->areaPrefix()}.dashboard";
    }

    /**
     * Peran internal lembaga, bukan peserta.
     */
    public function isInternal(): bool
    {
        return $this !== self::Participant;
    }

    /**
     * Peran yang wajib mengaktifkan autentikasi dua faktor.
     *
     * Owner dan Staf memegang akses ke data pribadi peserta serta
     * catatan pembayaran, sehingga kata sandi saja tidak memadai.
     */
    public function requiresTwoFactor(): bool
    {
        return in_array($this, [self::Owner, self::Staff], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $role): array => $carry + [$role->value => $role->label()],
            [],
        );
    }
}
