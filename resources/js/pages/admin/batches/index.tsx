import { Head, Link, router } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDateRange, formatRupiah } from '@/lib/format';
import {
    create,
    destroy,
    duplicate,
    edit,
    index,
} from '@/routes/admin/batches';
import { index as sessionsIndex } from '@/routes/admin/sessions';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';
import { hapus } from '@/lib/kirim';

interface Row {
    id: number;
    code: string;
    schemeName: string;
    startDate: string;
    endDate: string;
    quota: number;
    price: string;
    status: string;
    statusLabel: string;
    isPrivate: boolean;
}

const STATUS_TONE: Record<
    string,
    'neutral' | 'success' | 'warning' | 'danger'
> = {
    draft: 'neutral',
    open: 'success',
    closed: 'warning',
    running: 'success',
    completed: 'neutral',
    cancelled: 'danger',
};

export default function BatchAdminIndex({
    batches,
    statuses,
    filters,
}: {
    batches: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status: string };
}) {
    return (
        <>
            <Head title="Batch & Jadwal" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Batch & Jadwal</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {batches.total} batch terdaftar
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>Tambah Batch</Link>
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
                    rows={batches.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada batch terdaftar."
                    columns={[
                        {
                            header: 'Kode',
                            cell: (row) => (
                                <span className="font-mono text-xs">
                                    {row.code}
                                    {row.isPrivate && (
                                        <span className="ml-2 rounded bg-muted px-1.5 py-0.5 text-[10px]">
                                            privat
                                        </span>
                                    )}
                                </span>
                            ),
                        },
                        {
                            header: 'Skema',
                            cell: (row) => (
                                <Link
                                    href={edit(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.schemeName}
                                </Link>
                            ),
                        },
                        {
                            header: 'Tanggal',
                            cell: (row) =>
                                formatDateRange(row.startDate, row.endDate),
                        },
                        { header: 'Kuota', cell: (row) => row.quota },
                        {
                            header: 'Harga',
                            cell: (row) => formatRupiah(row.price),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={STATUS_TONE[row.status]}
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-2">
                                    <Link
                                        href={sessionsIndex(row.id)}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Sesi
                                    </Link>
                                    <Link
                                        href={edit(row.id)}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Ubah
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(duplicate(row.id).url)
                                        }
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Salin
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Arsipkan batch ${row.code}?`,
                                                )
                                            ) {
                                                hapus(destroy(row.id).url);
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

                <Pagination meta={batches} />
            </div>
        </>
    );
}

BatchAdminIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Batch & Jadwal', href: '/admin/batch' },
        ]}
    >
        {page}
    </AppLayout>
);
