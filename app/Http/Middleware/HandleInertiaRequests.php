<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Middleware;

use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'company' => fn (): array => $this->company(),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * Data lembaga yang dipakai header dan footer di setiap halaman.
     *
     * Dibungkus closure agar hanya dievaluasi saat prop benar-benar dikirim,
     * dan dibaca dari cache pengaturan sehingga tidak menambah query per request.
     *
     * @return array<string, mixed>
     */
    protected function company(): array
    {
        $settings = app(SettingStore::class);

        return [
            'name' => $settings->get('company.name'),
            'shortName' => $settings->get('company.short_name'),
            'legalName' => $settings->get('company.legal_name'),
            'operationalStatus' => $settings->get('company.operational_status'),
            'tagline' => $settings->get('company.tagline'),
            'ahuNumber' => $settings->get('company.ahu_number'),
            'nib' => $settings->get('company.nib'),
            'npwp' => $settings->get('company.npwp'),
            'address' => $settings->get('contact.address'),
            'email' => $settings->get('contact.email'),
            'whatsapp' => $settings->get('contact.whatsapp'),
            'phones' => $settings->get('contact.phones', []),
            'instagram' => $settings->get('social.instagram'),
            'bankName' => $settings->get('payment.bank_name'),
            'bankAccountNumber' => $settings->get('payment.bank_account_number'),
            'bankAccountName' => $settings->get('payment.bank_account_name'),
        ];
    }
}
