import { Head, Link, router } from '@inertiajs/react';
import { CalendarPlus, Users } from 'lucide-react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { layout, text, type Tone } from '@/lib/theme';
import { create, edit, index, registrants } from '@/routes/admin/events';
import type { Paginated } from '@/types/public';
import { Input } from '@/components/ui/input';

const EVENT_TONE: Record<string, Tone> = {
    draft: 'neutral',
    published: 'success',
    closed: 'warning',
    completed: 'info',
    cancelled: 'danger',
};

interface Row {
    id: number;
    title: string;
    slug: string;
    typeLabel: string;
    startsAtLabel: string;
    status: string;
    statusLabel: string;
    isFree: boolean;
    price: string;
    quota: number | null;
    seatsTaken: number;
    attendedCount: number;
    canDelete: boolean;
}

interface Props {
    events: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status?: string; cari?: string };
}

export default function EventAdminIndex({ events, statuses, filters }: Props) {
    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            index().url,
            { ...filters, ...next, page: undefined },
            { preserveState: true, replace: true },
        );

    return (
        <>
            <Head title="Seminar & Event" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Seminar &amp; Event</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {events.total} acara
                        </p>
                    </div>
                    <Link
                        href={create()}
                        className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <CalendarPlus className="size-4" aria-hidden />
                        Acara Baru
                    </Link>
                </div>

                <div className="flex flex-wrap gap-3">
                    <select
                        value={filters.status ?? ''}
                        onChange={(event) =>
                            apply({ status: event.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan status"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua status</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            const value = new FormData(event.currentTarget).get(
                                'cari',
                            );
                            apply({ cari: (value as string) || undefined });
                        }}
                    >
                        <Input
                            name="cari"
                            defaultValue={filters.cari}
                            placeholder="Cari judul acara"
                            className="w-64"
                        />
                    </form>
                </div>

                <DataTable
                    rows={events.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada acara pada filter ini."
                    columns={[
                        {
                            header: 'Acara',
                            cell: (row) => (
                                <div>
                                    <Link
                                        href={edit(row.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {row.title}
                                    </Link>
                                    <p className="text-xs text-muted-foreground">
                                        {row.typeLabel}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Waktu',
                            cell: (row) => row.startsAtLabel,
                        },
                        {
                            header: 'Harga',
                            cell: (row) =>
                                row.isFree ? 'Gratis' : formatRupiah(row.price),
                        },
                        {
                            header: 'Pendaftar',
                            cell: (row) => (
                                <Link
                                    href={registrants(row.id)}
                                    className="inline-flex items-center gap-1.5 hover:underline"
                                >
                                    <Users className="size-3.5" aria-hidden />
                                    {row.seatsTaken}
                                    {row.quota !== null && ` / ${row.quota}`}
                                    {row.attendedCount > 0 &&
                                        ` · hadir ${row.attendedCount}`}
                                </Link>
                            ),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={EVENT_TONE[row.status]}
                                />
                            ),
                        },
                    ]}
                />

                <Pagination meta={events} />
            </div>
        </>
    );
}

EventAdminIndex.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
