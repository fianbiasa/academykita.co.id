import { Head, Link, router } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { create, destroy, edit, index } from '@/routes/admin/posts';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';

interface Row {
    id: number;
    title: string;
    slug: string;
    categoryName: string | null;
    authorName: string;
    status: string;
    statusLabel: string;
    publishedAt: string | null;
    viewsCount: number;
}

const TONE: Record<string, 'neutral' | 'success' | 'warning' | 'danger'> = {
    draft: 'neutral',
    scheduled: 'warning',
    published: 'success',
    archived: 'neutral',
};

export default function PostAdminIndex({
    posts,
    statuses,
    filters,
}: {
    posts: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status: string };
}) {
    return (
        <>
            <Head title="Artikel" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Artikel</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {posts.total} artikel
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>Tulis Artikel</Link>
                    </Button>
                </div>

                <select
                    value={filters.status}
                    onChange={(event) =>
                        router.get(
                            index().url,
                            { status: event.target.value || undefined },
                            { preserveState: true },
                        )
                    }
                    aria-label="Saring berdasarkan status"
                    className="h-9 max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option value="">Semua status</option>
                    {statuses.map((status) => (
                        <option key={status.value} value={status.value}>
                            {status.label}
                        </option>
                    ))}
                </select>

                <DataTable
                    rows={posts.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada artikel."
                    columns={[
                        {
                            header: 'Judul',
                            cell: (row) => (
                                <Link
                                    href={edit(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.title}
                                </Link>
                            ),
                        },
                        {
                            header: 'Kategori',
                            cell: (row) => row.categoryName ?? '-',
                        },
                        { header: 'Penulis', cell: (row) => row.authorName },
                        {
                            header: 'Tayang',
                            cell: (row) => formatDate(row.publishedAt),
                        },
                        { header: 'Dibaca', cell: (row) => row.viewsCount },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={TONE[row.status]}
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-2">
                                    <Link
                                        href={edit(row.id)}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Ubah
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Arsipkan artikel "${row.title}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy(row.id).url,
                                                );
                                            }
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-rose-ink transition-colors hover:bg-ds-rose"
                                    >
                                        Arsipkan
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />

                <Pagination meta={posts} />
            </div>
        </>
    );
}

PostAdminIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Artikel', href: '/admin/artikel' },
        ]}
    >
        {page}
    </AppLayout>
);
