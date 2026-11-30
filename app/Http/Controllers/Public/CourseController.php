<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\CourseAccess;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Katalog kelas online untuk pengunjung.
 *
 * Berada di composition root karena memadukan Learning dengan Catalog
 * (skema yang menaungi kelasnya).
 */
class CourseController
{
    public function index(Request $request): Response
    {
        return inertia('public/courses/index', [
            'seo' => PageMeta::make(
                title: __('ui.seo.courses.title'),
                description: __('ui.seo.courses.description'),
                breadcrumbs: [__('ui.nav.courses') => route('courses.index')],
            ),
            'courses' => Course::query()
                ->published()
                ->with('scheme:id,name,slug')
                ->withCount('modules')
                ->when(
                    $request->string('cari')->toString(),
                    fn ($q, $term) => $q->where('title', 'like', cari_like($term)),
                )
                ->orderBy('title')
                ->paginate(12)
                ->withQueryString()
                ->through(fn (Course $course): array => [
                    'title' => $course->title,
                    'slug' => $course->slug,
                    'summary' => $course->summary,
                    'thumbnailPath' => $course->thumbnail_path,
                    'level' => $course->level->label(),
                    'accessType' => $course->access_type->label(),
                    'price' => $course->price,
                    'estimatedMinutes' => $course->estimated_minutes,
                    'modulesCount' => $course->modules_count,
                    'schemeName' => $course->scheme?->localizedName(),
                ]),
            'filters' => ['cari' => $request->string('cari')->toString()],
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->is_published, 404);

        $course->load(['modules.lessons', 'scheme:id,name,slug']);

        return inertia('public/courses/show', [
            'seo' => PageMeta::make(
                title: $course->title,
                description: $course->summary,
                image: $course->thumbnail_path === null ? null : '/storage/'.$course->thumbnail_path,
                schema: [
                    '@context' => 'https://schema.org',
                    '@type' => 'Course',
                    'name' => $course->title,
                    'description' => $course->summary ?? $course->title,
                    'url' => route('courses.show', $course),
                    'provider' => [
                        '@type' => 'EducationalOrganization',
                        'name' => setting('company.legal_name'),
                        'url' => route('home'),
                    ],
                ],
                breadcrumbs: [
                    __('ui.nav.courses') => route('courses.index'),
                    $course->title => route('courses.show', $course),
                ],
            ),
            'course' => [
                'title' => $course->title,
                'slug' => $course->slug,
                'summary' => $course->summary,
                'description' => $course->description,
                'thumbnailPath' => $course->thumbnail_path,
                'level' => $course->level->label(),
                'accessType' => $course->access_type->label(),
                'price' => $course->price,
                /*
                 * Dua penanda yang menentukan tombol apa yang ditampilkan.
                 * Sebelum keduanya ada, halaman ini memajang harga kelas
                 * yang dapat dibeli lalu menampilkan tombol "Daftar untuk
                 * Mengikuti" yang mengirim orang mendaftar batch — tiga
                 * kalimat yang saling bertentangan dalam satu kotak.
                 */
                'isPurchasable' => $course->access_type->requiresPayment()
                    && (float) $course->price > 0,
                'hasAccess' => app(CourseAccess::class)->canViewCourse($request->user(), $course),
                'estimatedMinutes' => $course->estimated_minutes,
                'requiresSequential' => $course->requires_sequential,
                'scheme' => $course->scheme?->only(['name', 'slug']),
                'modules' => $course->modules->map(fn (CourseModule $module): array => [
                    'title' => $module->title,
                    'summary' => $module->summary,
                    'lessons' => $module->lessons->map(fn (Lesson $lesson): array => [
                        'title' => $lesson->title,
                        'slug' => $lesson->slug,
                        'typeLabel' => $lesson->type->label(),
                        'durationSeconds' => $lesson->duration_seconds,
                        'isPreview' => $lesson->is_preview,
                    ])->all(),
                ])->all(),
            ],
        ]);
    }

    /**
     * Pelajaran pratinjau, terbuka tanpa mendaftar.
     *
     * Hanya pelajaran bertanda pratinjau yang dilayani di sini — selebihnya
     * 404, bukan 403, agar keberadaannya tidak ikut terungkap.
     */
    public function preview(Course $course, string $lessonSlug): Response
    {
        abort_unless($course->is_published, 404);

        $lesson = Lesson::query()
            ->whereIn('course_module_id', CourseModule::where('course_id', $course->getKey())->select('id'))
            ->where('slug', $lessonSlug)
            ->where('is_preview', true)
            ->first();

        abort_if($lesson === null, 404);

        return inertia('public/courses/preview', [
            'seo' => PageMeta::make(
                title: __('ui.seo.courses.preview_suffix', ['lesson' => $lesson->title]),
                description: $course->summary,
                breadcrumbs: [
                    __('ui.nav.courses') => route('courses.index'),
                    $course->title => route('courses.show', $course),
                ],
            ),
            'course' => ['title' => $course->title, 'slug' => $course->slug],
            'lesson' => [
                'title' => $lesson->title,
                'type' => $lesson->type->value,
                'typeLabel' => $lesson->type->label(),
                'content' => $lesson->content,
                'videoProvider' => $lesson->video_provider?->value,
                'videoUrl' => $lesson->video_url,
                'externalUrl' => $lesson->external_url,
            ],
        ]);
    }
}
