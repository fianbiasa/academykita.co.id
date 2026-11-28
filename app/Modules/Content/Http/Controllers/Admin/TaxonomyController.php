<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Models\PostCategory;
use App\Modules\Content\Models\Tag;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Kategori dan tag artikel. Keduanya dikelola di satu halaman karena
 * sama-sama ringkas dan selalu diurus bersamaan saat menulis artikel.
 */
class TaxonomyController
{
    public function index(): Response
    {
        return inertia('admin/taxonomy/index', [
            'categories' => PostCategory::withCount('posts')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (PostCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'sort_order' => $category->sort_order,
                    'postsCount' => $category->posts_count,
                ])
                ->all(),
            'tags' => Tag::withCount('posts')
                ->orderBy('name')
                ->get()
                ->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'postsCount' => $tag->posts_count,
                ])
                ->all(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        PostCategory::create($this->categoryRules($request));

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, PostCategory $category): RedirectResponse
    {
        $category->update($this->categoryRules($request, $category->id));

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(PostCategory $category): RedirectResponse
    {
        // Artikel memakai nullOnDelete, jadi penghapusan aman — tetapi kategori
        // yang masih dipakai sebaiknya dikosongkan dulu agar tidak mengejutkan.
        if ($category->posts()->exists()) {
            return back()->withErrors([
                'delete' => 'Kategori ini masih dipakai artikel. Pindahkan artikelnya terlebih dahulu.',
            ]);
        }

        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    public function storeTag(Request $request): RedirectResponse
    {
        Tag::create($this->tagRules($request));

        return back()->with('success', 'Tag berhasil ditambahkan.');
    }

    public function destroyTag(Tag $tag): RedirectResponse
    {
        $tag->delete();

        return back()->with('success', 'Tag dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryRules(Request $request, ?int $ignoreId = null): array
    {
        $this->authorizeStaff($request);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:130', Rule::unique('post_categories', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['name' => 'nama kategori', 'slug' => 'slug', 'sort_order' => 'urutan']);
    }

    /**
     * @return array<string, mixed>
     */
    private function tagRules(Request $request): array
    {
        $this->authorizeStaff($request);

        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:90', Rule::unique('tags', 'slug')],
        ], [], ['name' => 'nama tag', 'slug' => 'slug']);
    }

    private function authorizeStaff(Request $request): void
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);
    }
}
