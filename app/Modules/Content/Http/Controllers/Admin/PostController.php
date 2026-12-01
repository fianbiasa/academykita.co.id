<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Enums\PublishStatus;
use App\Modules\Content\Http\Requests\StorePostRequest;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\PostCategory;
use App\Modules\Content\Models\Tag;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class PostController
{
    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(Request $request): Response
    {
        return inertia('admin/posts/index', [
            'posts' => Post::query()
                ->with(['category:id,name', 'author:id,name'])
                ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
                ->latest('created_at')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Post $post): array => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'categoryName' => $post->category?->name,
                    'authorName' => $post->author->name,
                    'status' => $post->status->value,
                    'statusLabel' => $post->status->label(),
                    'publishedAt' => $post->published_at?->toDateString(),
                    'viewsCount' => $post->views_count,
                ]),
            'statuses' => $this->statusOptions(),
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function create(): Response
    {
        return inertia('admin/posts/form', $this->formOptions() + ['post' => null]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $data = $this->withCover($request, null);
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $post = Post::create($data + ['author_id' => $request->user()->id]);
        $post->tags()->sync($tags);

        return to_route('admin.posts.index')->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Post $post): Response
    {
        $post->load('tags:id');

        return inertia('admin/posts/form', $this->formOptions() + [
            'post' => [
                'id' => $post->id,
                'post_category_id' => $post->post_category_id,
                'title' => $post->title,
                'slug' => $post->slug,
                'type' => $post->type->value,
                'video_url' => $post->video_url,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'status' => $post->status->value,
                'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
                'reading_minutes' => $post->reading_minutes,
                'meta_title' => $post->meta_title,
                'meta_description' => $post->meta_description,
                'is_featured' => $post->is_featured,
                'tags' => $post->tags->pluck('id')->all(),
                'cover_path' => $post->cover_path,
            ],
        ]);
    }

    public function update(StorePostRequest $request, Post $post): RedirectResponse
    {
        $data = $this->withCover($request, $post);
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $post->update($data);
        $post->tags()->sync($tags);

        return to_route('admin.posts.index')->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return back()->with('success', 'Artikel diarsipkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function withCover(StorePostRequest $request, ?Post $post): array
    {
        $data = $request->validated();
        unset($data['cover']);

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $this->uploader->replace(
                $post?->cover_path,
                $request->file('cover'),
                'artikel/sampul',
            );
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => PostCategory::orderBy('name')->get(['id', 'name'])->all(),
            'availableTags' => Tag::orderBy('name')->get(['id', 'name'])->all(),
            'statuses' => $this->statusOptions(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (PublishStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            PublishStatus::cases(),
        );
    }
}
