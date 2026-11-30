<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Http\Requests\UpdateSettingsRequest;
use App\Modules\Platform\Models\Setting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class SettingController
{
    public function __construct(private readonly SettingStore $settings) {}

    public function index(): Response
    {
        /** @var Collection<int, Setting> $settings */
        $settings = Setting::orderBy('group')->orderBy('key')->get();

        $groups = $settings
            ->groupBy('group')
            ->map(fn (Collection $items): array => $items
                ->map(fn (Setting $setting): array => [
                    'key' => $setting->key,
                    'label' => $setting->label,
                    'type' => $setting->type,
                    'value' => $setting->value,
                ])
                ->values()
                ->all());

        return inertia('admin/settings', [
            'groups' => $groups,
            'groupLabels' => [
                'company' => 'Identitas & Legalitas',
                'contact' => 'Kontak',
                'social' => 'Media Sosial',
                'payment' => 'Pembayaran',
                'seo' => 'SEO',
                'affiliate' => 'Program Afiliasi',
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        foreach ($request->validated('settings') as $key => $value) {
            $this->settings->set($key, $value);
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
