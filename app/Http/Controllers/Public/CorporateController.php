<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Http\Requests\Public\StoreCorporateInquiryRequest;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Corporate\Events\InquiryReceived;
use App\Modules\Corporate\Models\Company;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class CorporateController
{
    public function index(): Response
    {
        return inertia('public/corporate', [
            'seo' => PageMeta::make(
                title: 'In-House Corporate Training',
                description: 'Pelatihan K3 di lokasi perusahaan Anda, dengan jadwal dan materi yang disesuaikan kebutuhan operasional.',
                breadcrumbs: ['Pelatihan Perusahaan' => route('corporate.index')],
            ),
            'schemes' => TrainingScheme::published()
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
                ->all(),
            'clients' => fn () => Company::partners()
                ->get(['name', 'logo_path', 'industry'])
                ->all(),
            'benefits' => [
                ['title' => 'Materi disesuaikan', 'description' => 'Kurikulum dirancang mengikuti risiko dan proses kerja di lokasi Anda.'],
                ['title' => 'Di lokasi Anda', 'description' => 'Pelatihan dapat diselenggarakan di site, kantor, atau di TUK KITA.'],
                ['title' => 'Jadwal fleksibel', 'description' => 'Waktu pelaksanaan menyesuaikan shift dan jadwal operasional perusahaan.'],
                ['title' => 'Sertifikasi resmi', 'description' => 'Uji kompetensi bersama LSP mitra, sertifikat diakui secara nasional.'],
            ],
        ]);
    }

    public function store(StoreCorporateInquiryRequest $request): RedirectResponse
    {
        InquiryReceived::dispatch(CorporateInquiry::create($request->validated()));

        return back()->with(
            'success',
            'Permintaan Anda sudah kami terima. Tim KITA akan menghubungi dalam 1x24 jam kerja.',
        );
    }
}
