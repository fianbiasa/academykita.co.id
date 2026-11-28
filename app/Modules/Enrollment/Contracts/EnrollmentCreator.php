<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Contracts;

use App\Modules\Enrollment\Exceptions\AlreadyEnrolled;
use App\Modules\Enrollment\Exceptions\SeatUnavailable;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;

/**
 * API publik modul Enrollment untuk membuat pendaftaran.
 */
interface EnrollmentCreator
{
    /**
     * Mendaftarkan peserta ke sebuah batch.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws SeatUnavailable
     * @throws AlreadyEnrolled
     */
    public function create(Batch $batch, User $participant, array $attributes = []): Enrollment;
}
