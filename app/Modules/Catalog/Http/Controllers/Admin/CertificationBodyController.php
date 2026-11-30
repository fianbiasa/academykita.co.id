<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Pengelolaan lembaga sertifikasi.
 *
 * Dulu empat case enum di kode, sehingga menambah LSP baru menuntut rilis.
 * Bentuknya mengikuti TrainingFieldController: satu halaman daftar dengan
 * formulir tambah dan ubah di tempat, karena barisnya sedikit dan jarang
 * berubah — halaman tersendiri untuk tiap baris hanya menambah klik.
 */
class CertificationBodyController
{
    public function index(): Response
    {
        return inertia('admin/certification-bodies/index', [
            'bodies' => CertificationBody::query()
                ->withCount('schemes')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (CertificationBody $body): array => [
                    'id' => $body->id,
                    'name' => $body->name,
                    'name_en' => $body->name_en,
                    'slug' => $body->slug,
                    'description' => $body->description,
                    'sort_order' => $body->sort_order,
                    'schemesCount' => $body->schemes_count,
                ])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CertificationBody::create($this->validated($request));

        return back()->with('success', 'Lembaga sertifikasi berhasil dibuat.');
    }

    public function update(Request $request, CertificationBody $body): RedirectResponse
    {
        $body->update($this->validated($request, $body->id));

        return back()->with('success', 'Lembaga sertifikasi berhasil diperbarui.');
    }

    public function destroy(CertificationBody $body): RedirectResponse
    {
        /*
         * Skema memakai restrictOnDelete, jadi lembaga yang masih dipakai
         * tidak dapat dihapus. Ditolak di sini agar pesannya terbaca staf,
         * bukan muncul sebagai galat SQL.
         */
        if ($body->schemes()->exists()) {
            return back()->withErrors([
                'delete' => 'Lembaga ini masih dipakai skema pelatihan. Pindahkan skemanya terlebih dahulu.',
            ]);
        }

        $body->delete();

        return back()->with('success', 'Lembaga sertifikasi dihapus.');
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
            'name' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            /*
             * Slug dipakai halaman daftar skema publik sebagai nilai
             * penyaring (`?lembaga=bnsp`). Alamat itu terindeks mesin
             * pencari dan dapat dibagikan, jadi mengubahnya memutus
             * tautan yang sudah beredar — bukan sekadar urusan tampilan.
             */
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', Rule::unique('certification_bodies', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
        ], [
            'name' => 'nama lembaga',
            'name_en' => 'nama Inggris',
            'slug' => 'slug',
            'description' => 'keterangan',
            'sort_order' => 'urutan',
        ]);
    }
}
