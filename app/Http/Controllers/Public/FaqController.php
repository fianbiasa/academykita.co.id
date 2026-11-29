<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Faq;
use App\Modules\Platform\Support\PageMeta;
use Inertia\Response;

class FaqController
{
    public function __invoke(): Response
    {
        $faqs = Faq::published()->get(['group', 'question', 'answer']);

        return inertia('public/faq', [
            'seo' => PageMeta::make(
                title: 'Pertanyaan yang Sering Diajukan',
                description: 'Jawaban atas pertanyaan seputar pendaftaran, pembayaran, pelaksanaan pelatihan, dan sertifikat.',
                breadcrumbs: ['FAQ' => route('faq')],
                /*
                 * FAQPage memenuhi syarat rich result Google: pertanyaannya
                 * dapat tampil langsung di halaman hasil pencarian. Syaratnya
                 * jawaban yang sama juga terlihat pengguna di halaman ini —
                 * dan memang demikian, keduanya dari sumber yang sama.
                 */
                schema: $faqs->isEmpty() ? [] : [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqs->map(fn (Faq $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq->question,
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq->answer,
                        ],
                    ])->all(),
                ],
            ),
            'groups' => $faqs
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
