<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\PostCategory;
use App\Modules\Content\Models\Tag;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\Request;
use Inertia\Response;

class BlogController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'kategori' => ['nullable', 'string', 'max:130'],
            'tag' => ['nullable', 'string', 'max:90'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $posts = Post::live()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->when($filters['kategori'] ?? null, fn ($q, $slug) => $q->whereHas(
                'category',
                fn ($c) => $c->where('slug', $slug),
            ))
            ->when($filters['tag'] ?? null, fn ($q, $slug) => $q->whereHas(
                'tags',
                fn ($t) => $t->where('slug', $slug),
            ))
            ->when($filters['cari'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('title', 'like', "%{$term}%")
                    ->orWhere('excerpt', 'like', "%{$term}%"),
            ))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString()
            ->through($this->card(...));

        return inertia('public/blog/index', [
            'seo' => PageMeta::make(
                title: 'Blog & Artikel K3',
                description: 'Artikel, regulasi, dan panduan praktis seputar keselamatan dan kesehatan kerja.',
                breadcrumbs: ['Blog' => route('blog.index')],
            ),
            'posts' => $posts,
            'categories' => PostCategory::orderBy('sort_order')->get(['name', 'slug'])->all(),
            'tags' => Tag::orderBy('name')->limit(20)->get(['name', 'slug'])->all(),
            'filters' => $filters,
        ]);
    }

    public function show(Post $post): Response
    {
        abort_unless(
            $post->status->value === 'published'
                && $post->published_at !== null
                && $post->published_at->isPast(),
            404,
        );

        $post->increment('views_count');
        $post->load(['category:id,name,slug', 'author:id,name,job_title', 'tags:id,name,slug']);

        return inertia('public/blog/show', [
            'seo' => PageMeta::make(
                title: $post->meta_title ?? $post->title,
                description: $post->meta_description ?? $post->excerpt,
                image: $post->cover_path === null ? null : '/storage/'.$post->cover_path,
                type: 'article',
                schema: [
                    '@context' => 'https://schema.org',
                    '@type' => 'Article',
                    'headline' => $post->title,
                    'description' => $post->excerpt ?? $post->title,
                    'datePublished' => $post->published_at->toIso8601String(),
                    'dateModified' => $post->updated_at?->toIso8601String(),
                    'mainEntityOfPage' => route('blog.show', $post),
                    'author' => ['@type' => 'Person', 'name' => $post->author->name],
                    'publisher' => [
                        '@type' => 'Organization',
                        'name' => setting('company.legal_name'),
                    ],
                ],
                breadcrumbs: [
                    'Blog' => route('blog.index'),
                    $post->title => route('blog.show', $post),
                ],
            ),
            'post' => [
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'coverPath' => $post->cover_path,
                'publishedAt' => $post->published_at->toDateString(),
                'readingMinutes' => $post->reading_minutes,
                'viewsCount' => $post->views_count,
                'metaTitle' => $post->meta_title,
                'metaDescription' => $post->meta_description,
                'category' => $post->category?->only(['name', 'slug']),
                'author' => [
                    'name' => $post->author->name,
                    'jobTitle' => $post->author->job_title,
                ],
                'tags' => $post->tags->map->only(['name', 'slug'])->all(),
            ],
            'related' => fn () => Post::live()
                ->where('post_category_id', $post->post_category_id)
                ->whereKeyNot($post->id)
                ->with('category:id,name,slug')
                ->limit(3)
                ->get()
                ->map($this->card(...))
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Post $post): array
    {
        return [
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'coverPath' => $post->cover_path,
            'publishedAt' => $post->published_at?->toDateString(),
            'readingMinutes' => $post->reading_minutes,
            'category' => $post->category?->only(['name', 'slug']),
        ];
    }
}
