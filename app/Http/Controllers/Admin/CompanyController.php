<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Corporate\Models\Company;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Pendataan perusahaan klien untuk pelatihan in-house.
 *
 * Tinggal di composition root karena memadukan Corporate dan Enrollment:
 * modul Corporate tidak boleh mengetahui adanya pendaftaran, sehingga jumlah
 * peserta per perusahaan tidak mungkin dihitung dari dalam modulnya sendiri.
 */
class CompanyController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $search = $filters['cari'] ?? null;

        $companies = Company::query()
            ->withCount('inquiries')
            ->when($search, function (Builder $query, string $term): void {
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', cari_like($term))
                        ->orWhere('city', 'like', cari_like($term))
                        ->orWhere('pic_name', 'like', cari_like($term));
                });
            })
            ->orderBy('name')
            ->get();

        $enrollmentCounts = $this->enrollmentCounts($companies->modelKeys());

        return inertia('admin/companies/index', [
            'companies' => $companies
                ->map(fn (Company $company): array => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                    'legal_name' => $company->legal_name,
                    'npwp' => $company->npwp,
                    'industry' => $company->industry,
                    'address' => $company->address,
                    'city' => $company->city,
                    'phone' => $company->phone,
                    'email' => $company->email,
                    'website' => $company->website,
                    'pic_name' => $company->pic_name,
                    'pic_position' => $company->pic_position,
                    'pic_phone' => $company->pic_phone,
                    'pic_email' => $company->pic_email,
                    'is_partner' => $company->is_partner,
                    'notes' => $company->notes,
                    'inquiriesCount' => $company->inquiries_count,
                    'enrollmentsCount' => $enrollmentCounts[$company->id] ?? 0,
                ])
                ->all(),
            'filters' => ['cari' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Company::create($this->validated($request));

        return back()->with('success', 'Perusahaan berhasil ditambahkan.');
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($this->validated($request, $company->id));

        return back()->with('success', 'Data perusahaan diperbarui.');
    }

    public function destroy(Request $request, Company $company): RedirectResponse
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);

        // Kunci asingnya nullOnDelete, jadi basis data TIDAK akan menolak
        // penghapusan — pendaftarannya hanya kehilangan tautan perusahaan
        // diam-diam, dan jejak penagihan in-house ikut lenyap. Karena itu
        // penolakannya dilakukan di sini.
        if (($this->enrollmentCounts([$company->id])[$company->id] ?? 0) > 0) {
            return back()->withErrors([
                'delete' => 'Perusahaan ini masih menaungi pendaftaran. Pindahkan pesertanya terlebih dahulu.',
            ]);
        }

        if ($company->inquiries()->exists()) {
            return back()->withErrors([
                'delete' => 'Perusahaan ini masih tertaut ke permintaan korporat.',
            ]);
        }

        $company->delete();

        return back()->with('success', 'Perusahaan dihapus.');
    }

    /**
     * Jumlah pendaftaran per perusahaan.
     *
     * @param  array<int, int|string>  $companyIds
     * @return array<int, int>
     */
    private function enrollmentCounts(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        return Enrollment::query()
            ->whereIn('company_id', $companyIds)
            ->selectRaw('company_id, count(*) as aggregate')
            ->groupBy('company_id')
            ->pluck('aggregate', 'company_id')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:210', Rule::unique('companies', 'slug')->ignore($ignoreId)],
            'legal_name' => ['nullable', 'string', 'max:220'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'industry' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email:rfc', 'max:180'],
            'website' => ['nullable', 'url', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'pic_position' => ['nullable', 'string', 'max:120'],
            'pic_phone' => ['nullable', 'string', 'max:25'],
            'pic_email' => ['nullable', 'email:rfc', 'max:180'],
            'is_partner' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'name' => 'nama perusahaan',
            'legal_name' => 'nama badan hukum',
            'industry' => 'bidang usaha',
            'address' => 'alamat',
            'city' => 'kota',
            'phone' => 'telepon',
            'email' => 'email',
            'website' => 'situs web',
            'pic_name' => 'nama PIC',
            'pic_position' => 'jabatan PIC',
            'pic_phone' => 'telepon PIC',
            'pic_email' => 'email PIC',
            'notes' => 'catatan',
        ]);

        // Staf tidak perlu memikirkan slug: dibuatkan dari namanya bila
        // dikosongkan, dengan akhiran angka bila ternyata sudah terpakai.
        if (! isset($validated['slug']) || $validated['slug'] === '') {
            $validated['slug'] = $this->uniqueSlug($validated['name'], $ignoreId);
        }

        return $validated;
    }

    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'perusahaan';
        $slug = $base;
        $suffix = 2;

        while (
            Company::where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
