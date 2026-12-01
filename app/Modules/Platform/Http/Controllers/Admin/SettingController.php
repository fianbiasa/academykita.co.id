<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Http\Controllers\Admin\KopSertifikatController;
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
        /*
         * Pengaturan rahasia TIDAK ikut ke halaman ini.
         *
         * Dulu nilainya dikirim apa adanya — yaitu blob terenkripsinya —
         * lalu dirender di dalam input. Menyimpan halaman ini membuat
         * blob itu dikirim balik dan dienkripsi SEKALI LAGI, sehingga
         * kunci API kirim.id berubah menjadi sampah yang tidak dapat
         * dipulihkan dengan sekali dekripsi. Gejalanya di produksi:
         * seluruh email berhenti terkirim dengan "401 Invalid or revoked
         * API key", seolah kuncinya dicabut penyedianya.
         *
         * Kunci rahasia dikelola di halaman Integrasi, yang memperlakukan
         * kolom kosong sebagai "tidak diubah" dan tidak pernah
         * menampilkan nilainya kembali.
         *
         * @var Collection<int, Setting> $settings
         */
        $settings = Setting::where('is_secret', false)
            ->orderBy('group')
            ->orderBy('key')
            ->get();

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
            /*
             * Keadaan berkas kop dibaca lewat composition root: berkasnya
             * milik modul Certification, yang tidak boleh diimpor dari
             * sini. Lihat dokumentasi/ARSITEKTUR.md §3.
             */
            'kop' => KopSertifikatController::terpasang(),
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
