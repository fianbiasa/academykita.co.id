<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Inertia\Response;

class MentorController
{
    public function index(): Response
    {
        return inertia('public/mentors/index', [
            'mentors' => User::query()
                ->where('role', UserRole::Mentor->value)
                ->where('is_active', true)
                ->whereHas('mentorProfile', fn ($q) => $q->where('is_published', true))
                ->with('mentorProfile')
                ->get()
                ->map(fn (User $mentor): array => [
                    'id' => $mentor->id,
                    'name' => $mentor->name,
                    'avatarPath' => $mentor->avatar_path,
                    'academicTitle' => $mentor->mentorProfile?->academic_title,
                    'headline' => $mentor->mentorProfile?->headline,
                    'expertise' => $mentor->mentorProfile->expertise ?? [],
                    'isAssessor' => (bool) $mentor->mentorProfile?->is_assessor,
                ])
                ->all(),
        ]);
    }
}
