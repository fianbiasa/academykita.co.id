<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Models;

use App\Modules\Content\Database\Factories\PageFactory;
use App\Modules\Content\Enums\PublishStatus;
use App\Modules\Content\Services\MenuSitus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $title
 * @property string $slug
 * @property PublishStatus $status
 */
#[Fillable(['title', 'slug', 'content', 'meta_title', 'meta_description', 'status'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /**
     * Menu situs ikut tersusun dari halaman statis, dan susunan itu
     * disimpan di cache. Tanpa pengosongan di sini, menghapus sebuah
     * halaman meninggalkan tautannya tetap tampil di menu — dan
     * pengunjung yang mengkliknya mendarat di 404. Mengganti slug
     * berakibat sama, karena alamat yang tersimpan di cache menunjuk
     * slug yang lama.
     */
    protected static function booted(): void
    {
        $kosongkanMenu = static function (): void {
            app(MenuSitus::class)->kosongkanCache();
        };

        static::saved($kosongkanMenu);
        static::deleted($kosongkanMenu);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => PublishStatus::class];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
