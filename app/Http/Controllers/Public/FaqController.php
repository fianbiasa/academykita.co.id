<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Faq;
use Inertia\Response;

class FaqController
{
    public function __invoke(): Response
    {
        return inertia('public/faq', [
            'groups' => Faq::published()
                ->get(['group', 'question', 'answer'])
                ->groupBy('group')
                ->map(fn ($items): array => $items->map->only(['question', 'answer'])->all())
                ->all(),
            'groupLabels' => [
                'umum' => 'Umum',
                'pendaftaran' => 'Pendaftaran',
                'pembayaran' => 'Pembayaran',
                'pelatihan' => 'Pelaksanaan Pelatihan',
                'sertifikat' => 'Sertifikat',
            ],
        ]);
    }
}
