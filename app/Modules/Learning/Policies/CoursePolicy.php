<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Policies;

use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Services\CourseAccess;
use App\Modules\Shared\Models\User;

class CoursePolicy
{
    public function __construct(private readonly CourseAccess $access) {}

    public function learn(User $user, Course $course): bool
    {
        return $this->access->canViewCourse($user, $course);
    }
}
