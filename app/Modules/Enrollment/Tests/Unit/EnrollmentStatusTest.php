<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Unit;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class EnrollmentStatusTest extends TestCase
{
    #[Test]
    public function transisi_maju_yang_wajar_diizinkan(): void
    {
        $this->assertTrue(
            EnrollmentStatus::PendingDocuments->canTransitionTo(EnrollmentStatus::PendingPayment),
        );
        $this->assertTrue(
            EnrollmentStatus::Paid->canTransitionTo(EnrollmentStatus::Verified),
        );
        $this->assertTrue(
            EnrollmentStatus::Active->canTransitionTo(EnrollmentStatus::Completed),
        );
    }

    #[Test]
    public function tidak_dapat_melompat_ke_selesai_tanpa_dibayar(): void
    {
        $this->assertFalse(
            EnrollmentStatus::PendingDocuments->canTransitionTo(EnrollmentStatus::Completed),
        );
        $this->assertFalse(
            EnrollmentStatus::PendingPayment->canTransitionTo(EnrollmentStatus::Active),
        );
    }

    #[Test]
    public function status_akhir_tidak_punya_transisi_lanjutan(): void
    {
        foreach ([EnrollmentStatus::Completed, EnrollmentStatus::Cancelled, EnrollmentStatus::Refunded] as $status) {
            $this->assertSame([], $status->allowedTransitions());
            $this->assertTrue($status->isFinal());
        }
    }

    #[Test]
    public function hanya_status_aktif_yang_menempati_kuota(): void
    {
        $this->assertTrue(EnrollmentStatus::PendingPayment->occupiesSeat());
        $this->assertTrue(EnrollmentStatus::Verified->occupiesSeat());
        $this->assertFalse(EnrollmentStatus::Draft->occupiesSeat());
        $this->assertFalse(EnrollmentStatus::Cancelled->occupiesSeat());
        $this->assertFalse(EnrollmentStatus::Refunded->occupiesSeat());
    }
}
