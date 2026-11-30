import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { SearchGroup, type SearchHit } from '@/components/search-results';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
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
    const { t } = useTranslation();

    return (
        <>
            <Head
                title={
                    keyword
                        ? t('search.head_title', { keyword })
                        : t('search.heading')
                }
            />

            <div className="bg-kita-navy-950 py-12">
                <div className="mx-auto max-w-3xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('search.heading')}
                    </h1>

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
                            {t('search.input_label')}
                        </label>
                        <input
                            id="q"
                            name="q"
                            defaultValue={keyword}
                            autoFocus
                            maxLength={100}
                            placeholder={t('search.placeholder')}
                            className="w-full rounded-full border border-white/20 bg-white/10 px-5 py-3 text-sm text-white placeholder:text-white/50"
                        />
                        <button
                            type="submit"
                            className="shrink-0 rounded-full bg-kita-green-500 px-6 py-3 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                        >
                            <Search className="size-4" aria-hidden />
                            <span className="sr-only">
                                {t('search.submit')}
                            </span>
                        </button>
                    </form>
                </div>
            </div>

            <div className="mx-auto max-w-3xl space-y-8 px-4 py-12">
                {results === null ? (
                    <p className="text-sm text-kita-navy-500">
                        {t('search.prompt')}
                    </p>
                ) : results.total === 0 ? (
                    <EmptyState
                        title={t('search.empty_title', { keyword })}
                        description={t('search.empty_description')}
                    />
                ) : (
                    <>
                        <p className="text-sm text-kita-navy-500">
                            {t('search.total', { count: results.total })}{' '}
                            <strong>&ldquo;{keyword}&rdquo;</strong>
                        </p>

                        <SearchGroup
                            label={t('search.group_schemes')}
                            hits={results.schemes}
                        />
                        <SearchGroup
                            label={t('search.group_batches')}
                            hits={results.batches}
                        />
                        <SearchGroup
                            label={t('search.group_courses')}
                            hits={results.courses}
                        />
                        <SearchGroup
                            label={t('search.group_events')}
                            hits={results.events}
                        />
                        <SearchGroup
                            label={t('search.group_posts')}
                            hits={results.posts}
                        />
                    </>
                )}
            </div>
        </>
    );
}

PublicSearch.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
