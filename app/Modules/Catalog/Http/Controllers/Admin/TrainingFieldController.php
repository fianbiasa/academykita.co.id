<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Shared\Enums\UserRole;
use App\Rules\NamaIkonLucideSah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class TrainingFieldController
{
    public function index(): Response
    {
        return inertia('admin/fields/index', [
            'fields' => TrainingField::query()
                ->withCount('schemes')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (TrainingField $field): array => [
                    'id' => $field->id,
                    'name' => $field->name,
                    'name_en' => $field->name_en,
                    'slug' => $field->slug,
                    'description' => $field->description,
                    'icon' => $field->icon,
                    'sort_order' => $field->sort_order,
                    'is_published' => $field->is_published,
                    'schemesCount' => $field->schemes_count,
                ])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        TrainingField::create($this->validated($request));

        return back()->with('success', 'Bidang pelatihan berhasil dibuat.');
    }

    public function update(Request $request, TrainingField $field): RedirectResponse
    {
        $field->update($this->validated($request, $field->id));

        return back()->with('success', 'Bidang pelatihan berhasil diperbarui.');
    }

    public function destroy(TrainingField $field): RedirectResponse
    {
        // Skema memakai restrictOnDelete, jadi bidang yang masih dipakai tidak
        // boleh dihapus. Ditolak di sini agar pesannya jelas, bukan error SQL.
        if ($field->schemes()->exists()) {
            return back()->withErrors([
                'delete' => 'Bidang ini masih dipakai skema pelatihan. Pindahkan skemanya terlebih dahulu.',
            ]);
        }

        $field->delete();

        return back()->with('success', 'Bidang pelatihan dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        abort_unless(
            $request->user()?->hasRole(UserRole::Owner, UserRole::Staff),
            403,
        );

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', Rule::unique('training_fields', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:60', new NamaIkonLucideSah],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['boolean'],
        ], [], [
            'name' => 'nama bidang',
            'slug' => 'slug',
            'description' => 'deskripsi',
            'icon' => 'ikon',
            'sort_order' => 'urutan',
        ]);
    }
}
