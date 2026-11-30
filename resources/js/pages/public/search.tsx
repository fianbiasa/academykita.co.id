import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { SearchGroup, type SearchHit } from '@/components/search-results';
import PublicLayout from '@/layouts/public-layout';
import { search } from '@/routes';

interface Props {
    keyword: string;
    results: {
        total: number;
        schemes: SearchHit[];
        batches: SearchHit[];
        courses: SearchHit[];
        events: SearchHit[];
        posts: SearchHit[];
    } | null;
}

export default function PublicSearch({ keyword, results }: Props) {
    return (
        <>
            <Head title={keyword ? `Pencarian: ${keyword}` : 'Pencarian'} />

            <div className="bg-kita-navy-950 py-12">
                <div className="mx-auto max-w-3xl px-4">
                    <h1 className="text-3xl font-bold text-white">Pencarian</h1>

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            const value = new FormData(event.currentTarget).get(
                                'q',
                            );
                            router.get(search().url, { q: value as string });
                        }}
                        className="mt-5 flex gap-2"
                    >
                        <label htmlFor="q" className="sr-only">
                            Kata kunci pencarian
                        </label>
                        <input
                            id="q"
                            name="q"
                            defaultValue={keyword}
                            autoFocus
                            maxLength={100}
                            placeholder="Cari pelatihan, jadwal, kelas, seminar, atau artikel"
                            className="w-full rounded-full border border-white/20 bg-white/10 px-5 py-3 text-sm text-white placeholder:text-white/50"
                        />
                        <button
                            type="submit"
                            className="shrink-0 rounded-full bg-kita-green-500 px-6 py-3 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                        >
                            <Search className="size-4" aria-hidden />
                            <span className="sr-only">Cari</span>
                        </button>
                    </form>
                </div>
            </div>

            <div className="mx-auto max-w-3xl space-y-8 px-4 py-12">
                {results === null ? (
                    <p className="text-sm text-kita-navy-500">
                        Ketik kata kunci untuk mulai mencari.
                    </p>
                ) : results.total === 0 ? (
                    <EmptyState
                        title={`Tidak ada hasil untuk "${keyword}"`}
                        description="Coba kata kunci yang lebih umum, misalnya nama bidang pelatihan atau kode skema."
                    />
                ) : (
                    <>
                        <p className="text-sm text-kita-navy-500">
                            {results.total} hasil untuk{' '}
                            <strong>&ldquo;{keyword}&rdquo;</strong>
                        </p>

                        <SearchGroup
                            label="Skema Pelatihan"
                            hits={results.schemes}
                        />
                        <SearchGroup
                            label="Jadwal Batch"
                            hits={results.batches}
                        />
                        <SearchGroup
                            label="Kelas Online"
                            hits={results.courses}
                        />
                        <SearchGroup
                            label="Seminar & Event"
                            hits={results.events}
                        />
                        <SearchGroup label="Artikel" hits={results.posts} />
                    </>
                )}
            </div>
        </>
    );
}

PublicSearch.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
