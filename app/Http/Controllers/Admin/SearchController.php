<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Corporate\Models\Company;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Pencarian area kerja.
 *
 * Menjangkau yang dicari staf sehari-hari: nomor pendaftaran, nama
 * peserta, kode batch, nomor sertifikat, dan perusahaan. Email peserta
 * ikut dicari karena itulah yang biasanya ada di tangan staf ketika
 * seseorang menelepon.
 */
class SearchController
{
    private const PER_GROUP = 8;

    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ], [], ['q' => 'kata kunci']);

        /*
         * Dibersihkan lebih dulu, bukan sesudah dipakai: kata kunci yang
         * hanya berisi "%" menyusut menjadi kosong, dan pencarian tanpa
         * kata kunci harus mengembalikan nol hasil — bukan seluruh katalog.
         */
        $keyword = cari_bersih($filters['q'] ?? '');

        return inertia('admin/search', [
            'keyword' => $keyword,
            'results' => $keyword === '' ? null : $this->search($keyword),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function search(string $keyword): array
    {
        $like = cari_like($keyword);

        $enrollments = Enrollment::query()
            ->with('participant:id,name,email', 'batch:id,code')
            ->where(fn ($q) => $q
                ->where('registration_number', 'like', $like)
                ->orWhereHas('participant', fn ($p) => $p
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)))
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();

        $participants = User::query()
            ->where('role', UserRole::Participant->value)
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->limit(self::PER_GROUP)
            ->get(['id', 'name', 'email']);

        $companies = Company::query()
            ->where('name', 'like', $like)
            ->limit(self::PER_GROUP)
            ->get(['id', 'name', 'city']);

        $batches = Batch::query()
            ->with('scheme:id,name')
            ->where('code', 'like', $like)
            ->orderByDesc('start_date')
            ->limit(self::PER_GROUP)
            ->get();

        $schemes = TrainingScheme::query()
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like))
            ->limit(self::PER_GROUP)
            ->get(['id', 'name', 'code']);

        $certificates = Certificate::query()
            ->where(fn ($q) => $q
                ->where('certificate_number', 'like', $like)
                ->orWhere('holder_name', 'like', $like))
            ->latest('id')
            ->limit(self::PER_GROUP)
            ->get();

        return [
            'total' => $enrollments->count() + $participants->count() + $companies->count()
                + $batches->count() + $schemes->count() + $certificates->count(),
            'enrollments' => $enrollments->map(fn (Enrollment $e): array => [
                'title' => $e->participant->name,
                /*
                 * NIK tidak pernah ikut, sesuai kebiasaan seluruh halaman
                 * admin lainnya. Nomor pendaftaran dan batch sudah cukup
                 * untuk menemukan orangnya.
                 */
                'subtitle' => $e->registration_number.' · '.$e->batch->code,
                'excerpt' => $e->status->label(),
                'url' => route('admin.enrollments.show', $e),
            ])->all(),
            'participants' => $participants->map(fn (User $u): array => [
                'title' => $u->name,
                'subtitle' => $u->email,
                'excerpt' => null,
                'url' => route('admin.users.index', ['cari' => $u->email]),
            ])->all(),
            'companies' => $companies->map(fn (Company $c): array => [
                'title' => $c->name,
                'subtitle' => $c->city,
                'excerpt' => null,
                'url' => route('admin.companies.index', ['cari' => $c->name]),
            ])->all(),
            'batches' => $batches->map(fn (Batch $b): array => [
                'title' => $b->code,
                'subtitle' => $b->scheme->name,
                'excerpt' => $b->start_date->translatedFormat('d M Y').' · '.$b->status->label(),
                'url' => route('admin.batches.edit', $b->id),
            ])->all(),
            'schemes' => $schemes->map(fn (TrainingScheme $s): array => [
                'title' => $s->name,
                'subtitle' => $s->code,
                'excerpt' => null,
                'url' => route('admin.schemes.edit', $s->id),
            ])->all(),
            'certificates' => $certificates->map(fn (Certificate $c): array => [
                'title' => $c->certificate_number,
                'subtitle' => $c->holder_name,
                'excerpt' => $c->status->label(),
                'url' => route('admin.certificates.show', $c->id),
            ])->all(),
        ];
    }
}
