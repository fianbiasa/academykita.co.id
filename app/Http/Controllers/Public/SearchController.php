<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Concerns\CountsBatchSeats;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Post;
use App\Modules\Event\Models\Event;
use App\Modules\Learning\Models\Course;
use App\Modules\Platform\Support\PageMeta;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Pencarian lintas isi situs publik.
 *
 * Memakai LIKE, bukan full-text. Full-text ditulis berbeda di SQLite
 * (FTS5) dan MariaDB (MATCH AGAINST), dan indeksnya perlu dirawat
 * sendiri — harga yang tidak sepadan untuk katalog berisi puluhan skema
 * dan ratusan artikel.
 */
class SearchController
{
    use CountsBatchSeats;

    /**
     * Hasil per kelompok dibatasi. Pencari yang mengetik "k3" tidak
     * menolong siapa pun dengan seratus baris; yang dicari ada di
     * beberapa teratas, dan sisanya dibuka lewat halaman kategorinya.
     */
    private const PER_GROUP = 6;

    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ], [], ['q' => 'kata kunci']);

        /*
         * Dibersihkan lebih dulu, bukan sesudah dipakai: kata kunci yang
         * hanya berisi "%" menyusut menjadi kosong, dan pencarian tanpa
         * kata kunci harus mengembalikan nol hasil — bukan seluruh katalog.
         */
        $keyword = cari_bersih($filters['q'] ?? '');

        return inertia('public/search', [
            'seo' => PageMeta::make(
                title: $keyword === ''
                    ? __('ui.seo.search.title')
                    : __('ui.seo.search.title_with_keyword', ['keyword' => $keyword]),
                description: __('ui.seo.search.description'),
                breadcrumbs: [__('ui.nav.search_label') => route('search')],
                // Halaman hasil pencarian tidak layak diindeks: isinya
                // bergantung pada kata kunci dan menggandakan halaman
                // yang sudah punya alamatnya sendiri.
                robots: 'noindex, follow',
            ),
            'keyword' => $keyword,
            'results' => $keyword === '' ? null : $this->search($keyword),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function search(string $keyword): array
    {
        $like = cari_like($keyword);

        $schemes = TrainingScheme::published()
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like))
            ->limit(self::PER_GROUP)
            ->get(['name', 'slug', 'code', 'summary']);

        $batches = $this->withSeatsTaken(Batch::publiclyVisible())
            ->upcoming()
            ->with('scheme:id,name')
            ->whereHas('scheme', fn ($q) => $q->where('name', 'like', $like))
            ->limit(self::PER_GROUP)
            ->get();

        $courses = Course::query()
            ->where('is_published', true)
            ->where('title', 'like', $like)
            ->limit(self::PER_GROUP)
            ->get(['title', 'slug', 'summary']);

        $events = Event::publiclyVisible()
            ->where('title', 'like', $like)
            ->orderByDesc('starts_at')
            ->limit(self::PER_GROUP)
            ->get();

        $posts = Post::live()
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('excerpt', 'like', $like))
            ->limit(self::PER_GROUP)
            ->get(['title', 'slug', 'excerpt', 'published_at']);

        return [
            'total' => $schemes->count() + $batches->count() + $courses->count()
                + $events->count() + $posts->count(),
            'schemes' => $schemes->map(fn (TrainingScheme $s): array => [
                'title' => $s->name,
                'subtitle' => $s->code,
                'excerpt' => $s->summary,
                'url' => route('schemes.show', $s->slug),
            ])->all(),
            'batches' => $batches->map(fn (Batch $b): array => [
                'title' => $b->scheme->localizedName(),
                'subtitle' => $b->code.' · '.$b->start_date->translatedFormat('d M Y'),
                'excerpt' => $b->seatsLeft() === 0
                    ? 'Kuota penuh'
                    : "Sisa {$b->seatsLeft()} kursi",
                'url' => route('batches.show', $b->code),
            ])->all(),
            'courses' => $courses->map(fn (Course $c): array => [
                'title' => $c->title,
                'subtitle' => 'Kelas online',
                'excerpt' => $c->summary,
                'url' => route('courses.show', $c->slug),
            ])->all(),
            'events' => $events->map(fn (Event $e): array => [
                'title' => $e->title,
                'subtitle' => $e->type->label().' · '.$e->starts_at->translatedFormat('d M Y'),
                'excerpt' => $e->status->label(),
                'url' => route('events.show', $e->slug),
            ])->all(),
            'posts' => $posts->map(fn (Post $p): array => [
                'title' => $p->title,
                'subtitle' => $p->published_at?->translatedFormat('d M Y'),
                'excerpt' => $p->excerpt,
                'url' => route('blog.show', $p->slug),
            ])->all(),
        ];
    }
}
