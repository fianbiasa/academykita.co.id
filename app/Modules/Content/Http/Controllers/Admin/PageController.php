<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\HtmlSanitizer;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class PageController
{
    public function index(): Response
    {
        return inertia('admin/pages/index', [
            'pages' => Page::orderBy('title')
                ->get()
                ->map(fn (Page $page): array => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'content' => $page->content,
                    'meta_title' => $page->meta_title,
                    'meta_description' => $page->meta_description,
                    'status' => $page->status->value,
                    'statusLabel' => $page->status->label(),
                    'updatedAt' => $page->updated_at?->toDateString(),
                ])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Page::create($this->validated($request));

        return back()->with('success', 'Halaman berhasil dibuat.');
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $page->update($this->validated($request, $page->id));

        return back()->with('success', 'Halaman berhasil diperbarui.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return back()->with('success', 'Halaman dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);
        /*
         * Dibersihkan sebelum divalidasi, sama seperti Form Request lain
         * yang menerima HTML. Halaman statis tidak punya Form Request
         * tersendiri, jadi penyisipannya di sini — bukan berarti boleh
         * dilewati.
         */
        $request->merge([
            'content' => app(HtmlSanitizer::class)->clean($request->string('content')->toString()),
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required', 'string', 'max:210',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                // Slug halaman statis dipakai sebagai URL akar, jadi tidak boleh
                // bentrok dengan prefiks route yang sudah ada.
                Rule::notIn(['admin', 'mentor', 'peserta', 'pelatihan', 'jadwal', 'blog', 'kontak', 'faq', 'mitra', 'pengajar', 'login', 'register', 'dashboard', 'settings']),
                Rule::unique('pages', 'slug')->ignore($ignoreId),
            ],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'status' => ['required', 'in:draft,published'],
        ], [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'slug.not_in' => 'Slug ini sudah dipakai halaman lain di sistem.',
        ], [
            'title' => 'judul',
            'slug' => 'slug',
            'content' => 'isi halaman',
            'status' => 'status',
        ]);
    }
}
