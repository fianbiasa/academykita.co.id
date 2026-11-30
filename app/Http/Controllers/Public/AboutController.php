<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Partner;
use App\Modules\Platform\Support\PageMeta;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Inertia\Response;

class AboutController
{
    public function __invoke(): Response
    {
        return inertia('public/about', [
            'seo' => PageMeta::make(
                title: __('ui.seo.about.title'),
                description: __('ui.seo.about.description', ['company' => setting('company.legal_name')]),
                breadcrumbs: [__('ui.footer.about_us') => route('about')],
            ),
            'personnel' => User::query()
                ->whereIn('role', [UserRole::Owner->value, UserRole::Staff->value])
                ->where('is_active', true)
                ->whereNotNull('job_title')
                ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
                ->get(['name', 'job_title'])
                ->map(fn (User $user): array => [
                    'name' => $user->name,
                    'jobTitle' => $user->job_title,
                ])
                ->all(),
            'partners' => fn () => Partner::published()
                ->get(['name', 'type', 'logo_path', 'description'])
                ->all(),
            /*
             * Huruf K-I-T-A adalah akronim nama lembaganya dan karena itu
             * tidak diterjemahkan; yang diterjemahkan hanya judul dan
             * uraiannya. Kuncinya tetap berbahasa Indonesia agar pasangan
             * huruf dan nilainya tidak putus saat bahasanya berganti.
             */
            'coreValues' => collect(['K' => 'kompeten', 'I' => 'inovatif', 'T' => 'terpercaya', 'A' => 'adaptif'])
                ->map(fn (string $key, string $letter): array => [
                    'letter' => $letter,
                    'title' => __('ui.about.core_value_titles.'.$key),
                    'description' => __('ui.about.core_values.'.$key),
                ])
                ->values()
                ->all(),
        ]);
    }
}
