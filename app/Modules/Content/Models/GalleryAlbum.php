<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Models;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Database\Factories\GalleryAlbumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu penyelenggaraan pelatihan yang terdokumentasi fotonya.
 *
 * @property string $title
 * @property string $slug
 * @property Carbon|null $held_on
 * @property bool $is_published
 */
#[Fillable([
    'training_scheme_id', 'title', 'slug', 'description',
    'held_on', 'location', 'is_published', 'sort_order',
])]
class GalleryAlbum extends Model
{
    /** @use HasFactory<GalleryAlbumFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Album yang layak ditampilkan kepada pengunjung.
     *
     * Album tanpa satu pun foto ikut disaring meskipun sudah ditandai
     * terbit. Ia kerangka yang baru dibuat staf dan belum sempat diisi,
     * dan menampilkannya hanya menghasilkan kartu kosong yang membawa
     * pengunjung ke halaman kosong pula.
     *
     * Terbaru lebih dulu. Galeri dokumentasi dibaca sebagai kabar
     * kegiatan, dan kegiatan tahun lalu bukan yang pertama ingin
     * dilihat orang. `sort_order` mendahuluinya agar staf tetap dapat
     * menyematkan album tertentu di puncak.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)
            ->has('photos')
            ->orderBy('sort_order')
            ->orderByDesc('held_on')
            ->orderByDesc('id');
    }

    /**
     * @return HasMany<GalleryPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }

    /**
     * Sampul album: foto pertamanya menurut urutan.
     *
     * Diturunkan, tidak disimpan. Kolom sampul tersendiri akan terus
     * menunjuk berkas yang sudah dihapus dari dalam album, dan tidak ada
     * apa pun di layar staf yang memberi tahu bahwa itu terjadi.
     */
    public function coverPath(): ?string
    {
        return $this->photos->first()?->path;
    }
}
