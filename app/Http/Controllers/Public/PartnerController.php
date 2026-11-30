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
use Inertia\Response;

class PartnerController
{
    public function __invoke(): Response
    {
        return inertia('public/partners', [
            'seo' => PageMeta::make(
                title: __('ui.seo.partners.title'),
                description: __('ui.seo.partners.description', ['company' => setting('company.short_name')]),
                breadcrumbs: [__('ui.nav.partners') => route('partners.index')],
            ),
            'partners' => Partner::published()
                ->get()
                ->map(fn (Partner $partner): array => [
                    'name' => $partner->name,
                    'type' => $partner->type,
                    'logoPath' => $partner->logo_path,
                    'website' => $partner->website,
                    'description' => $partner->description,
                    'mouScope' => $partner->mou_scope,
                    'mouSignedAt' => $partner->mou_signed_at?->toDateString(),
                ])
                ->all(),
            'cooperationScopes' => array_values(__('ui.partners.scopes')),
        ]);
    }
}
