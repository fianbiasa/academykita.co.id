<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Models\Partner;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class PartnerController
{
    public function index(): Response
    {
        return inertia('admin/partners/index', [
            'partners' => Partner::query()
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Partner $partner): array => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'type' => $partner->type,
                    'website' => $partner->website,
                    'description' => $partner->description,
                    'mou_number' => $partner->mou_number,
                    'mou_signed_at' => $partner->mou_signed_at?->toDateString(),
                    'mou_expires_at' => $partner->mou_expires_at?->toDateString(),
                    'mou_scope' => $partner->mou_scope,
                    'is_published' => $partner->is_published,
                    'sort_order' => $partner->sort_order,
                    'mouIsExpired' => $partner->mouIsExpired(),
                ])
                ->all(),
            'types' => [
                ['value' => 'lsp', 'label' => 'Lembaga Sertifikasi Profesi'],
                ['value' => 'lpk', 'label' => 'Lembaga Pelatihan Kerja'],
                ['value' => 'corporate', 'label' => 'Mitra Korporat'],
                ['value' => 'instansi', 'label' => 'Instansi'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Partner::create($this->validated($request));

        return back()->with('success', 'Mitra berhasil ditambahkan.');
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $partner->update($this->validated($request));

        return back()->with('success', 'Mitra berhasil diperbarui.');
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        $partner->delete();

        return back()->with('success', 'Mitra dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);

        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:lsp,lpk,corporate,instansi'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mou_number' => ['nullable', 'string', 'max:80'],
            'mou_signed_at' => ['nullable', 'date'],
            'mou_expires_at' => ['nullable', 'date', 'after:mou_signed_at'],
            'mou_scope' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'name' => 'nama mitra',
            'type' => 'jenis mitra',
            'mou_number' => 'nomor MoU',
            'mou_signed_at' => 'tanggal MoU',
            'mou_expires_at' => 'masa berlaku MoU',
            'mou_scope' => 'ruang lingkup MoU',
        ]);
    }
}
