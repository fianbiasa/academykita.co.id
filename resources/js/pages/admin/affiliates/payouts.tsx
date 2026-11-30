import { Head, Link, router } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { index } from '@/routes/admin/affiliates';
import { index as payoutsIndex, show } from '@/routes/admin/affiliates/payouts';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';

interface Row {
    id: number;
    reference: string;
    affiliateName: string | null;
    affiliateCode: string | null;
    grossAmount: string;
    taxAmount: string;
    netAmount: string;
    status: string;
    statusLabel: string;
    commissionsCount: number;
    bankName: string | null;
    bankAccountHolder: string | null;
    requestedAt: string | null;
    processedAt: string | null;
}

interface Props {
    payouts: Paginated<Row>;
    filters: { status: string };
    statuses: { value: string; label: string }[];
}

const tone = (status: string) =>
    status === 'paid'
        ? 'success'
        : status === 'rejected'
          ? 'danger'
          : status === 'approved'
            ? 'info'
            : 'warning';

export default function AffiliatePayouts({
    payouts,
    filters,
    statuses,
}: Props) {
    return (
        <>
            <Head title="Pencairan Komisi" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>
                            Pencairan Komisi
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Transfer dilakukan manual oleh staf, lalu buktinya
                            diunggah di halaman detail.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={index()}>Kembali ke Afiliasi</Link>
                    </Button>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Button
                        variant={filters.status ? 'outline' : 'default'}
                        onClick={() => router.get(payoutsIndex().url)}
                    >
                        Semua
                    </Button>
                    {statuses.map((status) => (
                        <Button
                            key={status.value}
                            variant={
                                filters.status === status.value
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() =>
                                router.get(payoutsIndex().url, {
                                    status: status.value,
                                })
                            }
                        >
                            {status.label}
                        </Button>
                    ))}
                </div>

                <DataTable
                    rows={payouts.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada pengajuan pencairan."
                    columns={[
                        {
                            header: 'Nomor',
                            cell: (row) => (
                                <Link
                                    href={show(row.reference)}
                                    className="font-mono text-xs hover:underline"
                                >
                                    {row.reference}
                                </Link>
                            ),
                        },
                        {
                            header: 'Afiliat',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">
                                        {row.affiliateName}
                                    </p>
                                    <p className="font-mono text-xs text-muted-foreground">
                                        {row.affiliateCode}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Komisi',
                            cell: (row) => `${row.commissionsCount} transaksi`,
                        },
                        {
                            header: 'Bruto',
                            cell: (row) => formatRupiah(row.grossAmount),
                        },
                        {
                            header: 'PPh',
                            cell: (row) =>
                                Number.parseFloat(row.taxAmount) > 0
                                    ? formatRupiah(row.taxAmount)
                                    : '—',
                        },
                        {
                            header: 'Diterima',
                            cell: (row) => (
                                <span className="font-medium">
                                    {formatRupiah(row.netAmount)}
                                </span>
                            ),
                        },
                        {
                            header: 'Rekening',
                            cell: (row) => (
                                <div className="text-xs">
                                    <p>{row.bankName}</p>
                                    <p className="text-muted-foreground">
                                        {row.bankAccountHolder}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Diajukan',
                            cell: (row) => row.requestedAt?.slice(0, 10) ?? '—',
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={tone(row.status)}
                                />
                            ),
                        },
                    ]}
                />

                <Pagination meta={payouts} />
            </div>
        </>
    );
}

AffiliatePayouts.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Afiliasi', href: '/admin/afiliasi' },
            { title: 'Pencairan', href: '/admin/afiliasi/pencairan' },
        ]}
    >
        {page}
    </AppLayout>
);
