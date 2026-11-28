<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Models\Faq;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class FaqController
{
    /**
     * @var list<array{value: string, label: string}>
     */
    private const GROUPS = [
        ['value' => 'umum', 'label' => 'Umum'],
        ['value' => 'pendaftaran', 'label' => 'Pendaftaran'],
        ['value' => 'pembayaran', 'label' => 'Pembayaran'],
        ['value' => 'pelatihan', 'label' => 'Pelaksanaan Pelatihan'],
        ['value' => 'sertifikat', 'label' => 'Sertifikat'],
    ];

    public function index(): Response
    {
        return inertia('admin/faqs/index', [
            'faqs' => Faq::orderBy('group')
                ->orderBy('sort_order')
                ->get(['id', 'group', 'question', 'answer', 'sort_order', 'is_published'])
                ->all(),
            'groups' => self::GROUPS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Faq::create($this->validated($request));

        return back()->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validated($request));

        return back()->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'FAQ dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);

        return $request->validate([
            'group' => ['required', 'in:umum,pendaftaran,pembayaran,pelatihan,sertifikat'],
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['boolean'],
        ], [], [
            'group' => 'kelompok',
            'question' => 'pertanyaan',
            'answer' => 'jawaban',
            'sort_order' => 'urutan',
        ]);
    }
}
