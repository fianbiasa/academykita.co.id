<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Policies;

use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\CourseAccess;
use App\Modules\Shared\Models\User;

class LessonPolicy
{
    public function __construct(private readonly CourseAccess $access) {}

    public function view(?User $user, Lesson $lesson): bool
    {
        return $this->access->canViewLesson($user, $lesson);
    }
}
