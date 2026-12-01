import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, CreditCard, FileCheck2, UserPlus } from 'lucide-react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { ENROLLMENT_TONE, layout, surface, text } from '@/lib/theme';
import { index, show } from '@/routes/admin/enrollments';
import { index as documentsIndex } from '@/routes/admin/documents';
import { create as manualCreate } from '@/routes/admin/enrollments/manual';
import type { Paginated } from '@/types/public';
import { Input } from '@/components/ui/input';

interface Row {
    registrationNumber: string;
    participantName: string;
    participantEmail: string;
    schemeName: string;
    batchCode: string;
    startDate: string;
    status: string;
    statusLabel: string;
    sourceLabel: string;
    totalAmount: string;
    createdAt: string | null;
}

interface Props {
    enrollments: Paginated<Row>;
    statuses: { value: string; label: string }[];
    batches: string[];
    filters: { status?: string; batch?: string; cari?: string };
    counts: {
        pendingDocuments: number;
        pendingPayment: number;
        readyToVerify: number;
    };
}

export default function EnrollmentAdminIndex({
    enrollments,
    statuses,
    batches,
    filters,
    counts,
}: Props) {
    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            index().url,
            { ...filters, ...next, page: undefined },
            { preserveState: true, replace: true },
        );

    const queues = [
        {
            label: 'Berkas menunggu tinjauan',
            value: counts.pendingDocuments,
            href: documentsIndex(),
            icon: FileCheck2,
        },
        {
            label: 'Menunggu pembayaran',
            value: counts.pendingPayment,
            href: index({ query: { status: 'pending_payment' } }),
            icon: CreditCard,
        },
        {
            label: 'Siap diverifikasi',
            value: counts.readyToVerify,
            href: index({ query: { status: 'paid' } }),
            icon: ClipboardCheck,
        },
    ];

    return (
        <>
            <Head title="Pendaftaran Peserta" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Pendaftaran Peserta</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {enrollments.total} pendaftaran
                        </p>
                    </div>
                    <Link
                        href={manualCreate()}
                        className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <UserPlus className="size-4" aria-hidden />
                        Pendaftaran Manual
                    </Link>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    {queues.map((queue) => (
                        <Link
                            key={queue.label}
                            href={queue.href}
                            className={`${surface.card} p-5 transition-colors hover:border-foreground/25`}
                        >
                            <queue.icon
                                className="size-5 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="mt-3 text-3xl font-bold">
                                {queue.value}
                            </p>
                            <p className={text.muted}>{queue.label}</p>
                        </Link>
                    ))}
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

                    <select
                        value={filters.batch ?? ''}
                        onChange={(event) =>
                            apply({ batch: event.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan batch"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua batch</option>
                        {batches.map((code) => (
                            <option key={code} value={code}>
                                {code}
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
                            placeholder="Cari nomor, nama, atau email"
                            className="w-64"
                        />
                    </form>
                </div>

                <DataTable
                    rows={enrollments.data}
                    rowKey={(row) => row.registrationNumber}
                    empty="Belum ada pendaftaran pada filter ini."
                    columns={[
                        {
                            header: 'Nomor',
                            cell: (row) => (
                                <Link
                                    href={show(row.registrationNumber)}
                                    className="font-mono text-xs hover:underline"
                                >
                                    {row.registrationNumber}
                                </Link>
                            ),
                        },
                        {
                            header: 'Peserta',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">
                                        {row.participantName}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.participantEmail}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Program',
                            cell: (row) => (
                                <div>
                                    <p>{row.schemeName}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.batchCode} ·{' '}
                                        {formatDate(row.startDate)}
                                    </p>
                                </div>
                            ),
                        },
                        { header: 'Sumber', cell: (row) => row.sourceLabel },
                        {
                            header: 'Tagihan',
                            cell: (row) => formatRupiah(row.totalAmount),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={ENROLLMENT_TONE[row.status]}
                                />
                            ),
                        },
                    ]}
                />

                <Pagination meta={enrollments} />
            </div>
        </>
    );
}

EnrollmentAdminIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Pendaftaran', href: '/admin/pendaftaran' },
        ]}
    >
        {page}
    </AppLayout>
);
