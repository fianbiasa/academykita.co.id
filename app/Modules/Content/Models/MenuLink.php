<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Models;

use App\Modules\Content\Database\Factories\MenuLinkFactory;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Platform\Enums\SupportedLocale;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Satu tautan dalam menu situs publik.
 *
 * @property MenuLocation $location
 * @property int|null $parent_id
 * @property string|null $translation_key
 * @property bool $is_system
 * @property bool $is_published
 */
#[Fillable([
    'location', 'parent_id', 'translation_key', 'label', 'label_en',
    'route_name', 'page_id', 'url', 'is_published', 'sort_order',
])]
class MenuLink extends Model
{
    /** @use HasFactory<MenuLinkFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => MenuLocation::class,
            'is_system' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /**
     * Tautan yang menaungi tautan ini, bila ia sebuah submenu.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Isi submenu di bawah tautan ini.
     *
     * Hanya tautan tingkat atas yang boleh punya anak — kedalamannya
     * dikunci dua tingkat di request validation. Lihat migrasi
     * 2026_12_03_160000 untuk alasannya.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Teks yang dibaca pengunjung, dalam bahasa yang sedang aktif.
     *
     * Item bawaan menempuh kamus antarmuka supaya "Beranda" benar-benar
     * menjadi "Home" ketika situs berpindah bahasa. Item kustom memakai
     * teks yang diketik staf, dengan `label_en` sebagai versi Inggris —
     * dan jatuh kembali ke label Indonesia bila staf tidak mengisinya,
     * karena menampilkan tautan tanpa teks sama sekali jauh lebih buruk
     * daripada menampilkannya dalam bahasa yang keliru.
     */
    public function resolvedLabel(SupportedLocale $locale): string
    {
        if ($this->translation_key !== null) {
            return __('ui.'.$this->translation_key, [], $locale->value);
        }

        if ($locale === SupportedLocale::English && $this->label_en !== null && $this->label_en !== '') {
            return $this->label_en;
        }

        return (string) $this->label;
    }

    /**
     * Alamat tujuan, atau null bila tautannya tidak dapat dipakai.
     *
     * Null bukan keadaan mustahil. Halaman yang ditunjuk dapat dihapus
     * (page_id menjadi null lewat nullOnDelete), dan nama route yang
     * tersimpan dapat lenyap ketika route-nya dibuang dari kode. Yang
     * memanggil WAJIB membuang tautan ber-target null, sebab
     * `route()` atas nama yang tidak terdaftar melempar pengecualian
     * dan merobohkan SELURUH halaman — menu ini ada di setiap halaman
     * publik.
     */
    public function target(): ?string
    {
        if ($this->route_name !== null) {
            return RouteFacade::has($this->route_name) ? route($this->route_name) : null;
        }

        if ($this->page_id !== null) {
            return $this->page === null ? null : route('pages.show', $this->page->slug);
        }

        return $this->url === '' ? null : $this->url;
    }
}
