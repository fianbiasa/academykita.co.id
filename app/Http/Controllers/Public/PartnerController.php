<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Partner;
use Inertia\Response;

class PartnerController
{
    public function __invoke(): Response
    {
        return inertia('public/partners', [
            'partners' => Partner::published()
                ->get()
                ->map(fn (Partner $partner): array => [
                    'name' => $partner->name,
                    'type' => $partner->type,
                    'logoPath' => $partner->logo_path,
                    'website' => $partner->website,
                    'description' => $partner->description,
                    'mouScope' => $partner->mou_scope,
                    'mouSignedAt' => $partner->mou_signed_at?->toDateString(),
                ])
                ->all(),
            'cooperationScopes' => [
                'Penunjukan lokasi TUK Sewaktu & Tempat Kerja resmi',
                'Penyediaan Asesor Kompetensi terlisensi BNSP',
                'Pengawasan mutu ujian dan rekomendasi penerbitan Sertifikat Kompetensi',
                'Pemanfaatan bersama fasilitas praktikum alat berat, simulator K3, dan laboratorium teknis',
                'Penyelenggaraan Pra-Asesmen bagi peserta pelatihan',
                'Penyediaan, verifikasi, dan pemeliharaan alat uji kompetensi',
                'Sertifikasi Jarak Jauh (SJJ) / Paperless Assessment System',
            ],
        ]);
    }
}
