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
                title: 'Tentang Kami',
                description: 'Profil, legalitas, dan rekam jejak '.setting('company.legal_name').' sebagai lembaga pelatihan dan Tempat Uji Kompetensi K3.',
                breadcrumbs: ['Tentang Kami' => route('about')],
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
            'coreValues' => [
                ['letter' => 'K', 'title' => 'Kompeten', 'description' => 'Mengedepankan kualitas dan keahlian tinggi.'],
                ['letter' => 'I', 'title' => 'Inovatif', 'description' => 'Memperbarui metode sesuai perkembangan teknologi.'],
                ['letter' => 'T', 'title' => 'Terpercaya', 'description' => 'Menjaga integritas seluruh proses pembelajaran.'],
                ['letter' => 'A', 'title' => 'Adaptif', 'description' => 'Menyesuaikan diri dengan kebutuhan pasar kerja.'],
            ],
        ]);
    }
}
