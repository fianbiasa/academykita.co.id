import { Head } from '@inertiajs/react';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';

interface Props {
    page: {
        title: string;
        content: string;
        metaTitle: string | null;
        metaDescription: string | null;
        updatedAt: string | null;
    };
}

export default function StaticPage({ page }: Props) {
    return (
        <>
            <Head>
                <title>{page.metaTitle ?? page.title}</title>
                {page.metaDescription && (
                    <meta name="description" content={page.metaDescription} />
                )}
            </Head>

            <div className="mx-auto max-w-3xl px-4 py-12">
                <h1 className="text-3xl font-bold text-kita-navy-900">
                    {page.title}
                </h1>
                {page.updatedAt && (
                    <p className="mt-2 text-xs text-kita-navy-500">
                        Terakhir diperbarui {formatDate(page.updatedAt)}
                    </p>
                )}
                <div
                    className="prose prose-sm mt-8 max-w-none text-kita-navy-700"
                    dangerouslySetInnerHTML={{ __html: page.content }}
                />
            </div>
        </>
    );
}

StaticPage.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
