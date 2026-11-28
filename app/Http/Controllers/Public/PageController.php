<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Page;
use Inertia\Response;

class PageController
{
    public function __invoke(Page $page): Response
    {
        abort_unless($page->status->value === 'published', 404);

        return inertia('public/page', [
            'page' => [
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
                'metaTitle' => $page->meta_title,
                'metaDescription' => $page->meta_description,
                'updatedAt' => $page->updated_at?->toDateString(),
            ],
        ]);
    }
}
