import { Head } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { ReportNav } from '@/components/admin/report-nav';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { layout, surface, text } from '@/lib/theme';

interface Outstanding {
    invoiceNumber: string;
    payerName: string | null;
    statusLabel: string;
    totalAmount: string;
    createdAt: string | null;
    ageDays: number | null;
}

interface Refund {
    invoiceNumber: string;
    payerName: string | null;
    totalAmount: string;
    refundedAt: string | null;
}

interface Props {
    outstanding: { total: number; count: number; rows: Outstanding[] };
    refunds: Refund[];
}

export default function ReportReceivables({ outstanding, refunds }: Props) {
    return (
        <>
            <Head title="Laporan — Piutang" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Piutang & Refund</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Tagihan yang belum lunas, diurutkan dari yang paling
                        lama menunggu.
                    </p>
                </div>

                <ReportNav />

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className={`${surface.card} p-5`}>
                        <p className="text-2xl font-bold">
                            {formatRupiah(outstanding.total)}
                        </p>
                        <p className={text.muted}>Total piutang berjalan</p>
                    </div>
                    <div className={`${surface.card} p-5`}>
                        <p className="text-2xl font-bold">
                            {outstanding.count}
                        </p>
                        <p className={text.muted}>Tagihan menunggu</p>
                    </div>
                </div>

                <section className="space-y-3">
                    <h2 className={text.sectionTitle}>Piutang berjalan</h2>
                    <DataTable
                        rows={outstanding.rows}
                        rowKey={(row) => row.invoiceNumber}
                        empty="Tidak ada tagihan yang menunggu pembayaran."
                        columns={[
                            {
                                header: 'Invoice',
                                cell: (row) => (
                                    <span className={text.mono}>
                                        {row.invoiceNumber}
                                    </span>
                                ),
                            },
                            {
                                header: 'Pembayar',
                                cell: (row) => row.payerName ?? '—',
                            },
                            {
                                header: 'Nominal',
                                cell: (row) => formatRupiah(row.totalAmount),
                            },
                            { header: 'Terbit', cell: (row) => row.createdAt },
                            {
                                header: 'Umur',
                                cell: (row) =>
                                    row.ageDays === null ? (
                                        '—'
                                    ) : (
                                        <StatusBadge
                                            label={`${row.ageDays} hari`}
                                            tone={
                                                row.ageDays > 14
                                                    ? 'danger'
                                                    : row.ageDays > 7
                                                      ? 'warning'
                                                      : 'neutral'
                                            }
                                        />
                                    ),
                            },
                            {
                                header: 'Status',
                                cell: (row) => row.statusLabel,
                            },
                        ]}
                    />
                </section>

                <section className="space-y-3">
                    <h2 className={text.sectionTitle}>Riwayat refund</h2>
                    <DataTable
                        rows={refunds}
                        rowKey={(row) => row.invoiceNumber}
                        empty="Belum pernah ada refund."
                        columns={[
                            {
                                header: 'Invoice',
                                cell: (row) => (
                                    <span className={text.mono}>
                                        {row.invoiceNumber}
                                    </span>
                                ),
                            },
                            {
                                header: 'Pembayar',
                                cell: (row) => row.payerName ?? '—',
                            },
                            {
                                header: 'Nominal',
                                cell: (row) => formatRupiah(row.totalAmount),
                            },
                            {
                                header: 'Tanggal refund',
                                cell: (row) => row.refundedAt ?? '—',
                            },
                        ]}
                    />
                </section>
            </div>
        </>
    );
}

ReportReceivables.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
