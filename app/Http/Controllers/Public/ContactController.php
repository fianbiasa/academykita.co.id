<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Http\Requests\Public\StoreContactMessageRequest;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class ContactController
{
    public function index(): Response
    {
        return inertia('public/contact', [
            'seo' => PageMeta::make(
                title: __('ui.seo.contact.title'),
                description: __('ui.seo.contact.description', ['company' => setting('company.legal_name')]),
                breadcrumbs: [__('ui.nav.contact') => route('contact.index')],
            ),
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        ContactMessage::create($request->validated());

        return back()->with('success', 'Pesan Anda sudah kami terima. Tim KITA akan menghubungi Anda.');
    }
}
