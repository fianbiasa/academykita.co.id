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
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
                    'supportsNesting' => $tempat->supportsNesting(),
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
                    'parentId' => $link->parent_id,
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

        /*
         * Induk yang masih berisi submenu tidak dihapus begitu saja.
         * Basis datanya memang menaikkan anak-anaknya ke tingkat atas
         * (nullOnDelete), tetapi hasilnya adalah tiga atau empat tautan
         * yang tiba-tiba menyeruak ke baris menu utama — persis yang
         * ingin dihindari staf ketika ia mengelompokkannya.
         */
        $isi = $link->children()->count();

        if ($isi > 0) {
            return back()->with('error', "Tautan ini masih menaungi {$isi} submenu. Pindahkan atau hapus isinya lebih dulu.");
        }

        $link->delete();
        $this->menu->kosongkanCache();

        return back()->with('success', 'Tautan menu dihapus.');
    }

    /**
     * Menyimpan urutan baru hasil seret di layar admin.
     *
     * Yang dikirim adalah daftar id satu kelompok bersaudara, sudah
     * dalam urutan barunya. Hanya bersaudara: memindahkan tautan masuk
     * atau keluar submenu dikerjakan lewat formulir, karena seret antar
     * tingkat pada daftar sedalam dua tingkat lebih sering salah sasaran
     * daripada tepat.
     */
    public function urutkan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            /*
             * Sembilan puluh sembilan, bukan angka bulat sembarang:
             * urutannya diberi jarak sepuluh dan kolomnya
             * unsignedSmallInteger yang divalidasi maksimal 999.
             */
            'ids' => ['required', 'array', 'min:1', 'max:99'],
            'ids.*' => ['integer', 'distinct', 'exists:menu_links,id'],
        ], attributes: ['ids' => 'urutan tautan']);

        $tautan = MenuLink::query()->findMany($data['ids']);

        /*
         * Seluruh id wajib satu kelompok: satu tempat, satu induk.
         * Antarmukanya memang tidak pernah mengirim yang lain, tetapi
         * permintaan yang disusun tangan bisa — dan kiriman campuran
         * akan menomori ulang dua kelompok sekaligus dengan angka yang
         * saling bertabrakan.
         */
        $seragam = $tautan->count() === count($data['ids'])
            && $tautan->pluck('location')->unique()->count() === 1
            && $tautan->pluck('parent_id')->unique()->count() === 1;

        if (! $seragam) {
            throw ValidationException::withMessages([
                'ids' => 'Urutan hanya dapat disusun di antara tautan yang sederajat dan berada di tempat yang sama.',
            ]);
        }

        foreach ($data['ids'] as $urutan => $id) {
            MenuLink::query()->whereKey($id)->update(['sort_order' => ($urutan + 1) * 10]);
        }

        $this->menu->kosongkanCache();

        return back()->with('success', 'Urutan menu disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?MenuLink $link): array
    {
        $bawaan = $link?->is_system === true;

        $aturan = [
            'location' => ['required', Rule::enum(MenuLocation::class), $this->tempatYangMuatIsinya($link)],
            /*
             * Induk boleh diatur untuk tautan bawaan juga. Justru
             * itulah bentuk yang paling dicari: mengelompokkan Pengajar,
             * Mitra, dan Galeri — ketiganya bawaan — ke bawah satu
             * tautan supaya baris menu utama berhenti memanjang.
             */
            'parent_id' => ['nullable', 'integer', $this->indukYangSah($link)],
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
            'parent_id' => 'induk',
            'label' => 'label',
            'label_en' => 'label bahasa Inggris',
            'page_id' => 'halaman statis',
            'url' => 'alamat',
            'sort_order' => 'urutan',
        ]);

        $data['parent_id'] = $data['parent_id'] ?? null;

        /*
         * Tempat anak tidak dipercayakan kepada formulir, melainkan
         * disalin dari induknya. Keduanya wajib sama — MenuSitus hanya
         * menempelkan anak pada induk yang sekolom — dan satu-satunya
         * cara memastikannya adalah tidak memberi kesempatan kepada
         * keduanya untuk berbeda.
         */
        if ($data['parent_id'] !== null) {
            $induk = MenuLink::query()->find((int) $data['parent_id']);

            if ($induk !== null) {
                $data['location'] = $induk->location->value;
            }
        }

        /*
         * Item bawaan: hanya tempat, induk, visibilitas, dan urutannya
         * yang disimpan. Labelnya milik kamus antarmuka, dan menimpanya
         * dengan teks yang diketik staf membuat menu berbahasa Inggris
         * menampilkan kata Indonesia.
         */
        if ($bawaan) {
            return array_intersect_key($data, array_flip(['location', 'parent_id', 'is_published', 'sort_order']));
        }

        $data['page_id'] = $data['page_id'] ?? null;
        $data['url'] = $data['page_id'] === null ? ($data['url'] ?? null) : null;

        return $data;
    }

    /**
     * Aturan yang menolak memindahkan induk ke tempat tanpa submenu.
     *
     * Kaki halaman digambar rata. Dibiarkan pindah, induknya tetap
     * tampil sementara seluruh isi submenunya lenyap dari layar tanpa
     * satu pun pesan — hilang dari pandangan, padahal barisnya masih
     * utuh di basis data.
     *
     * Aturan inilah yang juga menjaga satu janji lain tetap benar:
     * tempat seorang anak selalu sama dengan tempat induknya. Yang baru
     * disimpan menyalinnya dari induk, dan yang sudah tersimpan tidak
     * pernah dapat ditinggalkan induknya pindah tempat.
     */
    private function tempatYangMuatIsinya(?MenuLink $link): Closure
    {
        return function (string $atribut, mixed $nilai, Closure $gagal) use ($link): void {
            if ($link === null || ! $link->children()->exists()) {
                return;
            }

            $tempat = MenuLocation::tryFrom(is_string($nilai) ? $nilai : '');

            if ($tempat !== null && ! $tempat->supportsNesting()) {
                $gagal($tempat->label().' digambar sebagai daftar rata, sehingga tidak dapat menampung tautan yang menaungi submenu. Pindahkan isinya lebih dulu.');
            }
        };
    }

    /**
     * Aturan yang menjaga menu tetap dua tingkat dan tidak melingkar.
     *
     * Empat hal yang masing-masing merusak dengan caranya sendiri:
     * tautan yang menjadi induk dirinya sendiri membuat penyusunan menu
     * berputar tanpa henti; induk yang sudah berada di dalam submenu
     * melahirkan tingkat ketiga yang tidak punya desain; kaki halaman
     * digambar sebagai daftar rata sehingga submenu di sana tidak akan
     * pernah terlihat; dan tautan yang sendirinya masih menaungi
     * submenu, bila diselipkan ke dalam submenu lain, menyeret seluruh
     * isinya ke tingkat ketiga.
     */
    private function indukYangSah(?MenuLink $link): Closure
    {
        return function (string $atribut, mixed $nilai, Closure $gagal) use ($link): void {
            /*
             * Yang bukan bilangan dilewatkan tanpa komentar: aturan
             * `integer` di sebelahnya sudah melaporkannya, dan dua
             * pesan untuk satu kesalahan hanya membingungkan.
             */
            if (! is_numeric($nilai)) {
                return;
            }

            $induk = MenuLink::query()->find((int) $nilai);

            if ($induk === null) {
                $gagal('Tautan induk yang dipilih sudah tidak ada.');

                return;
            }

            if ($link !== null && (int) $induk->getKey() === (int) $link->getKey()) {
                $gagal('Sebuah tautan tidak dapat diletakkan di bawah dirinya sendiri.');

                return;
            }

            if ($induk->parent_id !== null) {
                $gagal('Tautan induk itu sendiri sudah berada di dalam submenu. Menu situs hanya dua tingkat.');

                return;
            }

            if (! $induk->location->supportsNesting()) {
                $gagal($induk->location->label().' digambar sebagai daftar rata, sehingga tidak menerima submenu.');

                return;
            }

            if ($link !== null && $link->children()->exists()) {
                $gagal('Tautan ini masih menaungi submenu, jadi ia tidak dapat dipindahkan ke dalam submenu lain. Pindahkan isinya lebih dulu.');
            }
        };
    }
}
