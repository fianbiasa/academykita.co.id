<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Platform\Support\PageMeta;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class MentorController
{
    public function index(): Response
    {
        return inertia('public/mentors/index', [
            'seo' => PageMeta::make(
                title: __('ui.seo.mentors.title'),
                description: __('ui.seo.mentors.description', ['company' => setting('company.short_name')]),
                breadcrumbs: [__('ui.nav.mentors') => route('mentors.index')],
            ),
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
                    'academicTitle' => $mentor->mentorProfile->academic_title,
                    'headline' => $mentor->mentorProfile->headline,
                    'expertise' => $mentor->mentorProfile->expertise ?? [],
                    'isAssessor' => $mentor->mentorProfile->is_assessor,
                ])
                ->all(),
        ]);
    }

    public function show(User $mentor): Response
    {
        abort_unless(
            $mentor->role === UserRole::Mentor
                && $mentor->is_active
                && $mentor->mentorProfile->is_published,
            404,
        );

        // Setelah pemeriksaan di atas, profil dijamin ada dan dipublikasikan.
        $profile = $mentor->mentorProfile;

        return inertia('public/mentors/show', [
            'seo' => PageMeta::make(
                title: $mentor->name,
                description: $profile->headline ?? __('ui.seo.mentors.profile_description', [
                    'name' => $mentor->name,
                    'company' => setting('company.short_name'),
                ]),
                image: $mentor->avatar_path === null ? null : '/storage/'.$mentor->avatar_path,
                schema: [
                    '@context' => 'https://schema.org',
                    '@type' => 'Person',
                    'name' => $mentor->name,
                    'jobTitle' => $profile->headline ?? __('ui.mentor.default_job_title'),
                    'knowsAbout' => $profile->expertise ?? [],
                    'url' => route('mentors.show', $mentor),
                    'worksFor' => [
                        '@type' => 'EducationalOrganization',
                        'name' => setting('company.legal_name'),
                    ],
                ],
                breadcrumbs: [
                    __('ui.nav.mentors') => route('mentors.index'),
                    $mentor->name => route('mentors.show', $mentor),
                ],
            ),
            'mentor' => [
                'id' => $mentor->id,
                'name' => $mentor->name,
                'avatarPath' => $mentor->avatar_path,
                'academicTitle' => $profile->academic_title,
                'headline' => $profile->headline,
                'bio' => $profile->bio,
                'expertise' => $profile->expertise ?? [],
                'certifications' => $profile->certifications ?? [],
                'isAssessor' => $profile->is_assessor,
                'assessorLicenseNumber' => $profile->is_assessor
                    ? $profile->assessor_license_number
                    : null,
                'linkedinUrl' => $profile->linkedin_url,
            ],
            // Skema yang pernah diampu, ditelusuri lewat penugasan batch.
            // Relasi ini melintasi modul, karena itu kuerinya ada di
            // composition root dan bukan di dalam modul Shared.
            'schemes' => Inertia::defer(fn () => Batch::query()
                ->whereHas('mentors', fn ($q) => $q->whereKey($mentor->id))
                ->with('scheme:id,name,slug,summary')
                ->get()
                ->pluck('scheme')
                ->filter()
                ->unique('id')
                ->values()
                ->map(fn ($scheme): array => [
                    'name' => $scheme->localizedName(),
                    'slug' => $scheme->slug,
                    'summary' => $scheme->localizedSummary(),
                ])
                ->all()),
            'upcomingBatches' => Inertia::defer(fn () => Batch::publiclyVisible()
                ->upcoming()
                ->whereHas('mentors', fn ($q) => $q->whereKey($mentor->id))
                ->with('scheme:id,name,slug')
                ->limit(5)
                ->get()
                ->map(fn (Batch $batch): array => [
                    'code' => $batch->code,
                    'schemeName' => $batch->scheme->localizedName(),
                    'startDate' => $batch->start_date->toDateString(),
                    'endDate' => $batch->end_date->toDateString(),
                ])
                ->all()),
        ]);
    }
}
