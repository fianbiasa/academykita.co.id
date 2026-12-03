<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\MenuLink;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Services\MenuSitus;
use App\Modules\Platform\Enums\SupportedLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Susunan menu situs publik.
 *
 * Inilah layar yang membuat halaman statis buatan staf dapat diletakkan
 * di menu. Sebelum ada tabelnya, menu ditulis keras sebagai konstanta
 * TypeScript: halaman baru hanya dapat dibuka dengan mengetik
 * alamatnya, dan menaruhnya di menu menuntut penyuntingan kode lalu
 * deploy ulang.
 */
class MenuLinkController
{
    public function __construct(private readonly MenuSitus $menu) {}

    public function index(): Response
    {
        return inertia('admin/menu/index', [
            'locations' => array_map(
                fn (MenuLocation $tempat): array => [
                    'value' => $tempat->value,
                    'label' => $tempat->label(),
                    'description' => $tempat->description(),
                ],
                MenuLocation::cases(),
            ),
            'links' => MenuLink::query()
                ->with('page:id,title,slug')
                ->orderBy('location')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (MenuLink $link): array => [
                    'id' => $link->id,
                    'location' => $link->location->value,
                    'label' => $link->resolvedLabel(SupportedLocale::Indonesian),
                    'labelEn' => $link->label_en,
                    'customLabel' => $link->label,
                    'translationKey' => $link->translation_key,
                    'routeName' => $link->route_name,
                    'pageId' => $link->page_id,
                    'pageTitle' => $link->page?->title,
                    'url' => $link->url,
                    'isSystem' => $link->is_system,
                    'isPublished' => $link->is_published,
                    'sortOrder' => $link->sort_order,
                    /*
                     * Tujuan yang gagal diselesaikan dikirim apa adanya
                     * sebagai null, supaya layar staf dapat menandainya
                     * rusak. Di situs publik tautan seperti ini dibuang
                     * diam-diam — tanpa penanda di sini, tidak ada
                     * satu pun tempat yang memberi tahu bahwa ia hilang.
                     */
                    'target' => $link->target(),
                ])
                ->all(),
            'pages' => Page::orderBy('title')->get(['id', 'title', 'slug'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        MenuLink::create($this->validated($request, null));
        $this->menu->kosongkanCache();

        return back()->with('success', 'Tautan menu ditambahkan.');
    }

    public function update(Request $request, MenuLink $link): RedirectResponse
    {
        $link->update($this->validated($request, $link));
        $this->menu->kosongkanCache();

        return back()->with('success', 'Tautan menu diperbarui.');
    }

    public function destroy(MenuLink $link): RedirectResponse
    {
        /*
         * Item bawaan hanya dapat disembunyikan, tidak dihapus.
         * Membuang "Beranda" dari menu adalah kekeliruan tanpa tombol
         * urung, dan menanamnya kembali menuntut deploy — seedernya
         * sengaja tidak pernah menimpa apa pun yang sudah ada.
         */
        abort_if($link->is_system, 403, 'Tautan bawaan tidak dapat dihapus. Sembunyikan saja bila tidak ingin ditampilkan.');

        $link->delete();
        $this->menu->kosongkanCache();

        return back()->with('success', 'Tautan menu dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?MenuLink $link): array
    {
        $bawaan = $link?->is_system === true;

        $aturan = [
            'location' => ['required', Rule::enum(MenuLocation::class)],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];

        /*
         * Tujuan dan label item bawaan tidak ikut divalidasi, dan tidak
         * ikut disimpan. Labelnya milik kamus antarmuka — menimpanya
         * dengan teks yang diketik staf membuat menu berbahasa Inggris
         * menampilkan kata Indonesia.
         */
        if (! $bawaan) {
            $aturan += [
                'label' => ['required', 'string', 'max:60'],
                'label_en' => ['nullable', 'string', 'max:60'],
                /*
                 * Tepat satu tujuan, ditegakkan oleh dua aturan bawaan
                 * Laravel yang saling melengkapi: `prohibits` menolak
                 * keduanya terisi, dan `requiredIf` menolak keduanya
                 * kosong. Dibiarkan longgar, target() memilih sendiri
                 * salah satunya dan staf tidak pernah tahu yang mana.
                 */
                'page_id' => ['nullable', 'exists:pages,id', 'prohibits:url'],
                'url' => [
                    'nullable', 'string', 'max:255',
                    Rule::requiredIf(fn (): bool => blank($request->input('page_id'))),
                ],
            ];
        }

        $data = $request->validate($aturan, [
            'page_id.prohibits' => 'Pilih salah satu saja: halaman statis ATAU alamat, tidak keduanya.',
            'url.required' => 'Pilih satu halaman statis, atau isi alamat tujuannya.',
        ], [
            'location' => 'tempat menu',
            'label' => 'label',
            'label_en' => 'label bahasa Inggris',
            'page_id' => 'halaman statis',
            'url' => 'alamat',
            'sort_order' => 'urutan',
        ]);

        /*
         * Item bawaan: hanya tempat, visibilitas, dan urutannya yang
         * disimpan. Labelnya milik kamus antarmuka, dan menimpanya
         * dengan teks yang diketik staf membuat menu berbahasa Inggris
         * menampilkan kata Indonesia.
         */
        if ($bawaan) {
            return array_intersect_key($data, array_flip(['location', 'is_published', 'sort_order']));
        }

        $data['page_id'] = $data['page_id'] ?? null;
        $data['url'] = $data['page_id'] === null ? ($data['url'] ?? null) : null;

        return $data;
    }
}
