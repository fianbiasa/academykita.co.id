import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import { MediaImage } from '@/components/public/media-image';
import { Input } from '@/components/ui/input';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { PlayOverlay, VideoBadge } from '@/components/public/video-badge';
import { useTranslation } from '@/lib/i18n';
import { index, show } from '@/routes/blog';
import type { Paginated, PostCard } from '@/types/public';

interface Props {
    posts: Paginated<PostCard>;
    categories: { name: string; slug: string }[];
    tags: { name: string; slug: string }[];
    filters: { kategori?: string; tag?: string; cari?: string };
}

export default function BlogIndex({ posts, categories, tags, filters }: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.cari ?? '');

    const apply = (next: Record<string, string | undefined>) => {
        router.get(
            index().url,
            { ...filters, ...next, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('blog.heading')}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        {t('blog.lead')}
                    </p>
                </div>
            </div>

            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-10 lg:grid-cols-4">
                <div className="lg:col-span-3">
                    {posts.data.length > 0 ? (
                        <div className="grid gap-6 sm:grid-cols-2">
                            {posts.data.map((post) => (
                                <article
                                    key={post.slug}
                                    className="flex flex-col rounded-xl border border-kita-navy-100 bg-white p-5 transition-shadow hover:shadow-lg"
                                >
                                    {post.coverPath && (
                                        <div className="relative mb-4">
                                            <MediaImage
                                                path={post.coverPath}
                                                alt={t('blog.cover_alt', {
                                                    title: post.title,
                                                })}
                                                width={640}
                                                height={360}
                                                className="aspect-video w-full rounded-xl object-cover"
                                            />
                                            {post.isVideo && <PlayOverlay />}
                                        </div>
                                    )}

                                    <div className="flex flex-wrap items-center gap-2">
                                        {post.category && (
                                            <Link
                                                href={index({
                                                    query: {
                                                        kategori:
                                                            post.category.slug,
                                                    },
                                                })}
                                                className="text-xs font-medium text-kita-navy-600 hover:text-kita-green-700"
                                            >
                                                {post.category.name}
                                            </Link>
                                        )}
                                        {post.isVideo && <VideoBadge />}
                                    </div>
                                    <h2 className="mt-2 text-base font-semibold text-kita-navy-900">
                                        <Link
                                            href={show(post.slug)}
                                            className="hover:text-kita-navy-700"
                                        >
                                            {post.title}
                                        </Link>
                                    </h2>
                                    {post.excerpt && (
                                        <p className="mt-2 line-clamp-3 text-sm text-kita-navy-500">
                                            {post.excerpt}
                                        </p>
                                    )}
                                    <p className="mt-4 text-xs text-kita-navy-500">
                                        {formatDate(post.publishedAt)}
                                        {post.readingMinutes &&
                                            ` · ${t('common.reading_minutes', { count: post.readingMinutes })}`}
                                    </p>
                                </article>
                            ))}
                        </div>
                    ) : (
                        <EmptyState
                            title={t('blog.empty_title')}
                            description={t('blog.empty_description')}
                        />
                    )}

                    <Pagination meta={posts} />
                </div>

                <aside className="space-y-8">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            apply({ cari: search || undefined });
                        }}
                    >
                        <div className="relative">
                            <Search
                                className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-kita-navy-300"
                                aria-hidden
                            />
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder={t('blog.search_placeholder')}
                                aria-label={t('blog.search_placeholder')}
                                className="pl-9"
                            />
                        </div>
                    </form>

                    {categories.length > 0 && (
                        <div>
                            <h2 className="text-sm font-semibold text-kita-navy-900">
                                {t('blog.categories')}
                            </h2>
                            <ul className="mt-3 space-y-2">
                                {categories.map((category) => (
                                    <li key={category.slug}>
                                        <Link
                                            href={index({
                                                query: {
                                                    kategori: category.slug,
                                                },
                                            })}
                                            className={
                                                filters.kategori ===
                                                category.slug
                                                    ? 'text-sm font-medium text-kita-green-700'
                                                    : 'text-sm text-kita-navy-500 hover:text-kita-navy-700'
                                            }
                                        >
                                            {category.name}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {tags.length > 0 && (
                        <div>
                            <h2 className="text-sm font-semibold text-kita-navy-900">
                                {t('blog.tags')}
                            </h2>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {tags.map((tag) => (
                                    <Link
                                        key={tag.slug}
                                        href={index({
                                            query: { tag: tag.slug },
                                        })}
                                        className="rounded-full bg-kita-navy-50 px-3 py-1 text-xs text-kita-navy-500 hover:bg-kita-green-100 hover:text-kita-green-700"
                                    >
                                        {tag.name}
                                    </Link>
                                ))}
                            </div>
                        </div>
                    )}
                </aside>
            </div>
        </>
    );
}

BlogIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
