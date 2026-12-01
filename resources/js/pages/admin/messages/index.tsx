import { Head, router } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import AppLayout from '@/layouts/app-layout';
import { index, update } from '@/routes/admin/messages';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';
import { perbarui } from '@/lib/kirim';

interface Row {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    subject: string | null;
    message: string;
    status: string;
    statusLabel: string;
    handlerName: string | null;
    createdAt: string | null;
}

const TONE: Record<string, 'neutral' | 'success' | 'warning' | 'danger'> = {
    new: 'warning',
    read: 'neutral',
    replied: 'success',
    archived: 'neutral',
};

export default function MessageIndex({
    messages,
    statuses,
    filters,
}: {
    messages: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status: string };
}) {
    return (
        <>
            <Head title="Pesan Masuk" />

            <div className={`${layout.page}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>Pesan Masuk</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {messages.total} pesan dari form kontak
                    </p>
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
                    rows={messages.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada pesan masuk."
                    columns={[
                        {
                            header: 'Pengirim',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.email}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Pesan',
                            cell: (row) => (
                                <div className="max-w-md">
                                    {row.subject && (
                                        <p className="font-medium">
                                            {row.subject}
                                        </p>
                                    )}
                                    <p className="line-clamp-2 text-xs text-muted-foreground">
                                        {row.message}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Ditangani',
                            cell: (row) => row.handlerName ?? '-',
                        },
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
                            header: 'Ubah status',
                            className: 'text-right',
                            cell: (row) => (
                                <select
                                    value={row.status}
                                    onChange={(event) =>
                                        perbarui(update(row.id).url, {
                                            status: event.target.value,
                                        })
                                    }
                                    aria-label={`Ubah status pesan dari ${row.name}`}
                                    className="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                                >
                                    {statuses.map((status) => (
                                        <option
                                            key={status.value}
                                            value={status.value}
                                        >
                                            {status.label}
                                        </option>
                                    ))}
                                </select>
                            ),
                        },
                    ]}
                />

                <Pagination meta={messages} />
            </div>
        </>
    );
}

MessageIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Pesan Masuk', href: '/admin/pesan' },
        ]}
    >
        {page}
    </AppLayout>
);
