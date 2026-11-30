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
                title: __('ui.seo.faq.title'),
                description: __('ui.seo.faq.description'),
                breadcrumbs: [__('ui.nav.faq') => route('faq')],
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
            /*
             * Label grup dibaca dari kamus, bukan ditulis di sini. Kolom
             * `group` di basis data tetap bernilai Indonesia — itu kunci,
             * bukan teks yang dibaca pengunjung.
             */
            'groupLabels' => __('ui.faq.groups'),
        ]);
    }
}
