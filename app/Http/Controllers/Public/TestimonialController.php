<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Testimonial;
use App\Modules\Platform\Support\PageMeta;
use App\Support\TautanVideo;
use Inertia\Response;

/**
 * Halaman satu testimoni.
 *
 * Di beranda testimoni hanya kutipan yang terpotong. Halaman ini
 * memberinya ruang untuk dibaca utuh, dan alamat yang dapat dibagikan
 * — alumni yang bangga akan membagikannya sendiri, dan itu jauh lebih
 * meyakinkan daripada iklan.
 */
class TestimonialController
{
    public function __invoke(Testimonial $testimonial): Response
    {
        abort_unless($testimonial->is_published, 404);

        $testimonial->loadMissing('scheme:id,name,slug');

        return inertia('public/testimonials/show', [
            'seo' => PageMeta::make(
                title: "Testimoni {$testimonial->name}",
                description: str($testimonial->content)->stripTags()->limit(160)->value(),
                image: $testimonial->photo_path,
                type: 'article',
                breadcrumbs: [
                    'Beranda' => route('home'),
                    "Testimoni {$testimonial->name}" => route('testimonials.show', $testimonial),
                ],
            ),
            'testimonial' => [
                'name' => $testimonial->name,
                'jobTitle' => $testimonial->job_title,
                'companyName' => $testimonial->company_name,
                'content' => $testimonial->content,
                'rating' => $testimonial->rating,
                'photoPath' => $testimonial->photo_path,
                /*
                 * Alamat sematan dibangun di SERVER, bukan di peramban.
                 * Yang sampai ke klien sudah berupa alamat yang sah —
                 * tidak ada apa pun yang diketik staf dirender mentah.
                 */
                'videoEmbed' => TautanVideo::sematan($testimonial->video_url),
                'schemeName' => $testimonial->scheme?->name,
                'schemeSlug' => $testimonial->scheme?->slug,
            ],
            'lainnya' => Testimonial::published()
                ->whereKeyNot($testimonial->getKey())
                ->limit(3)
                ->get(['name', 'slug', 'job_title', 'company_name', 'content', 'photo_path'])
                ->map(fn (Testimonial $t): array => [
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'jobTitle' => $t->job_title,
                    'companyName' => $t->company_name,
                    'excerpt' => str($t->content)->limit(120)->value(),
                    'photoPath' => $t->photo_path,
                ])
                ->values()
                ->all(),
        ]);
    }
}
