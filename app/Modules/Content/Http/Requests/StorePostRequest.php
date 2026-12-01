<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Requests;

use App\Modules\Content\Enums\PostType;
use App\Modules\Content\Enums\PublishStatus;
use App\Modules\Content\Models\Post;
use App\Modules\Platform\Concerns\SanitisesHtml;
use App\Modules\Shared\Enums\UserRole;
use App\Rules\TautanVideoDikenali;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StorePostRequest extends FormRequest
{
    use SanitisesHtml;

    /**
     * @return list<string>
     */
    protected function htmlFields(): array
    {
        return ['content'];
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole(UserRole::Owner, UserRole::Staff);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $post = $this->route('post');
        $postId = $post instanceof Post ? $post->id : null;

        return [
            'post_category_id' => ['nullable', Rule::exists('post_categories', 'id')],
            'title' => ['required', 'string', 'max:220'],
            'slug' => ['required', 'string', 'max:230', Rule::unique('posts', 'slug')->ignore($postId)],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'content' => ['required', 'string'],
            'type' => ['required', Rule::enum(PostType::class)],
            /*
             * Wajib hanya ketika jenisnya video. Artikel video tanpa
             * videonya bukan artikel video — ia halaman kosong yang
             * menjanjikan tontonan.
             */
            'video_url' => [
                Rule::requiredIf(fn (): bool => $this->input('type') === PostType::Video->value),
                'nullable', 'string', 'max:500', new TautanVideoDikenali,
            ],
            'status' => ['required', new Enum(PublishStatus::class)],
            'published_at' => ['nullable', 'date', 'required_if:status,published'],
            'reading_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'is_featured' => ['boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => [Rule::exists('tags', 'id')],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'post_category_id' => 'kategori',
            'title' => 'judul',
            'slug' => 'slug',
            'excerpt' => 'ringkasan',
            'content' => 'isi artikel',
            'type' => 'jenis artikel',
            'video_url' => 'tautan video',
            'status' => 'status',
            'published_at' => 'tanggal tayang',
            'cover' => 'gambar sampul',
        ];
    }
}
