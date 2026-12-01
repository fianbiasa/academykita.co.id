import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { SearchGroup, type SearchHit } from '@/components/search-results';
import AppLayout from '@/layouts/app-layout';
import { layout, text } from '@/lib/theme';
import { search } from '@/routes/admin';
import { Input } from '@/components/ui/input';

interface Props {
    keyword: string;
    results: {
        total: number;
        enrollments: SearchHit[];
        participants: SearchHit[];
        companies: SearchHit[];
        batches: SearchHit[];
        schemes: SearchHit[];
        certificates: SearchHit[];
    } | null;
}

export default function AdminSearch({ keyword, results }: Props) {
    return (
        <>
            <Head title={keyword ? `Cari: ${keyword}` : 'Pencarian'} />

            <div className={`${layout.page} mx-auto max-w-3xl`}>
                <div>
                    <h1 className={text.pageTitle}>Pencarian</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Nomor pendaftaran, nama atau email peserta, kode batch,
                        nomor sertifikat, dan perusahaan.
                    </p>
                </div>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        const value = new FormData(event.currentTarget).get(
                            'q',
                        );
                        router.get(search().url, { q: value as string });
                    }}
                    className="flex gap-2"
                >
                    <label htmlFor="q" className="sr-only">
                        Kata kunci pencarian
                    </label>
                    <Input
                        id="q"
                        name="q"
                        defaultValue={keyword}
                        autoFocus
                        maxLength={100}
                        placeholder="Mis. REG-2026-900001, Budi, atau PK3U-2026-01"
                    />
                    <button
                        type="submit"
                        className="shrink-0 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <Search className="size-4" aria-hidden />
                        <span className="sr-only">Cari</span>
                    </button>
                </form>

                {results === null ? (
                    <p className={text.muted}>
                        Ketik kata kunci untuk mulai mencari.
                    </p>
                ) : results.total === 0 ? (
                    <EmptyState
                        title={`Tidak ada hasil untuk "${keyword}"`}
                        description="Periksa kembali penulisannya, atau coba sebagian namanya saja."
                    />
                ) : (
                    <div className="space-y-8">
                        <p className={text.muted}>
                            {results.total} hasil untuk{' '}
                            <strong>&ldquo;{keyword}&rdquo;</strong>
                        </p>

                        <SearchGroup
                            label="Pendaftaran"
                            hits={results.enrollments}
                        />
                        <SearchGroup
                            label="Sertifikat"
                            hits={results.certificates}
                        />
                        <SearchGroup
                            label="Akun Peserta"
                            hits={results.participants}
                        />
                        <SearchGroup label="Batch" hits={results.batches} />
                        <SearchGroup label="Skema" hits={results.schemes} />
                        <SearchGroup
                            label="Perusahaan"
                            hits={results.companies}
                        />
                    </div>
                )}
            </div>
        </>
    );
}

AdminSearch.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
