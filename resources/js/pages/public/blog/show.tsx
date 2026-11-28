import { Link, usePage } from '@inertiajs/react';
import { MediaImage } from '@/components/public/media-image';
import { Seo } from '@/components/public/seo';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { index, show } from '@/routes/blog';
import type { CompanyInfo, PostCard } from '@/types/public';

interface Props {
    post: {
        title: string;
        slug: string;
        excerpt: string | null;
        content: string;
        coverPath: string | null;
        publishedAt: string;
        readingMinutes: number | null;
        viewsCount: number;
        metaTitle: string | null;
        metaDescription: string | null;
        category: { name: string; slug: string } | null;
        author: { name: string; jobTitle: string | null };
        tags: { name: string; slug: string }[];
    };
    related: PostCard[];
}

export default function BlogShow({ post, related }: Props) {
    const { company } = usePage<{ company: CompanyInfo }>().props;

    return (
        <>
            <Seo
                title={post.metaTitle ?? post.title}
                description={post.metaDescription ?? post.excerpt}
                type="article"
                schema={{
                    '@context': 'https://schema.org',
                    '@type': 'Article',
                    headline: post.title,
                    description: post.excerpt ?? post.title,
                    datePublished: post.publishedAt,
                    author: { '@type': 'Person', name: post.author.name },
                    publisher: {
                        '@type': 'Organization',
                        name: company.legalName,
                    },
                }}
            />

            <article className="mx-auto max-w-3xl px-4 py-12">
                <nav
                    aria-label="Breadcrumb"
                    className="text-xs text-kita-navy-500"
                >
                    <Link href={index()} className="hover:text-kita-navy-700">
                        Blog
                    </Link>
                    {post.category && (
                        <>
                            <span className="mx-2">/</span>
                            <Link
                                href={index({
                                    query: { kategori: post.category.slug },
                                })}
                                className="hover:text-kita-navy-700"
                            >
                                {post.category.name}
                            </Link>
                        </>
                    )}
                </nav>

                <h1 className="mt-4 text-3xl font-bold text-kita-navy-900">
                    {post.title}
                </h1>

                <div className="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-kita-navy-500">
                    <span>{post.author.name}</span>
                    <span aria-hidden>·</span>
                    <time dateTime={post.publishedAt}>
                        {formatDate(post.publishedAt)}
                    </time>
                    {post.readingMinutes && (
                        <>
                            <span aria-hidden>·</span>
                            <span>{post.readingMinutes} menit baca</span>
                        </>
                    )}
                </div>

                {post.coverPath && (
                    <MediaImage
                        path={post.coverPath}
                        alt={`Sampul artikel ${post.title}`}
                        width={1200}
                        height={630}
                        priority
                        className="mt-8 aspect-[1200/630] w-full rounded-xl object-cover"
                    />
                )}

                <div
                    className="prose prose-sm mt-8 max-w-none text-kita-navy-700"
                    dangerouslySetInnerHTML={{ __html: post.content }}
                />

                {post.tags.length > 0 && (
                    <div className="mt-10 flex flex-wrap gap-2 border-t border-kita-navy-100 pt-6">
                        {post.tags.map((tag) => (
                            <Link
                                key={tag.slug}
                                href={index({ query: { tag: tag.slug } })}
                                className="rounded-full bg-kita-navy-50 px-3 py-1 text-xs text-kita-navy-500 hover:bg-kita-green-100 hover:text-kita-green-700"
                            >
                                {tag.name}
                            </Link>
                        ))}
                    </div>
                )}
            </article>

            {related.length > 0 && (
                <section className="border-t border-kita-navy-100 bg-kita-navy-50/40 py-12">
                    <div className="mx-auto max-w-3xl px-4">
                        <h2 className="text-lg font-bold text-kita-navy-900">
                            Artikel Terkait
                        </h2>
                        <ul className="mt-5 space-y-4">
                            {related.map((item) => (
                                <li key={item.slug}>
                                    <Link
                                        href={show(item.slug)}
                                        className="text-sm font-medium text-kita-navy-900 hover:text-kita-navy-700"
                                    >
                                        {item.title}
                                    </Link>
                                    <p className="text-xs text-kita-navy-500">
                                        {formatDate(item.publishedAt)}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            )}
        </>
    );
}

BlogShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
