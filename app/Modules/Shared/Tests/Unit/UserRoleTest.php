<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Tests\Unit;

use App\Modules\Shared\Enums\UserRole;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    #[Test]
    public function owner_dan_staf_berbagi_area_admin(): void
    {
        $this->assertSame('admin', UserRole::Owner->areaPrefix());
        $this->assertSame('admin', UserRole::Staff->areaPrefix());
        $this->assertSame('mentor', UserRole::Mentor->areaPrefix());
        $this->assertSame('peserta', UserRole::Participant->areaPrefix());
    }

    #[Test]
    public function hanya_peserta_yang_bukan_peran_internal(): void
    {
        $this->assertFalse(UserRole::Participant->isInternal());

        foreach ([UserRole::Owner, UserRole::Staff, UserRole::Mentor] as $role) {
            $this->assertTrue($role->isInternal());
        }
    }

    #[Test]
    public function dua_faktor_diwajibkan_bagi_pemegang_data_sensitif(): void
    {
        $this->assertTrue(UserRole::Owner->requiresTwoFactor());
        $this->assertTrue(UserRole::Staff->requiresTwoFactor());
        $this->assertFalse(UserRole::Mentor->requiresTwoFactor());
        $this->assertFalse(UserRole::Participant->requiresTwoFactor());
    }

    #[Test]
    public function setiap_peran_punya_label_indonesia(): void
    {
        $this->assertSame(
            ['owner' => 'Pemilik', 'staff' => 'Staf', 'mentor' => 'Mentor', 'participant' => 'Peserta'],
            UserRole::options(),
        );
    }
}
