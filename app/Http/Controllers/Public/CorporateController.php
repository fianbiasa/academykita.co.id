<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Http\Requests\Public\StoreCorporateInquiryRequest;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Corporate\Events\InquiryReceived;
use App\Modules\Corporate\Models\Company;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class CorporateController
{
    public function index(): Response
    {
        return inertia('public/corporate', [
            'seo' => PageMeta::make(
                title: __('ui.seo.corporate.title'),
                description: __('ui.seo.corporate.description'),
                breadcrumbs: [__('ui.nav.corporate') => route('corporate.index')],
            ),
            'schemes' => TrainingScheme::published()
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
                ->all(),
            'clients' => fn () => Company::partners()
                ->get(['name', 'logo_path', 'industry'])
                ->all(),
            'benefits' => array_values(__('ui.corporate.benefits')),
        ]);
    }

    public function store(StoreCorporateInquiryRequest $request): RedirectResponse
    {
        InquiryReceived::dispatch(CorporateInquiry::create($request->validated()));

        return back()->with('success', __('ui.corporate.flash_success'));
    }
}
