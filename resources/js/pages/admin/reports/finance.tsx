import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { DataTable } from '@/components/admin/data-table';
import { ReportNav } from '@/components/admin/report-nav';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { layout, surface, text } from '@/lib/theme';
import { exportMethod, finance } from '@/routes/admin/reports';
import { Input } from '@/components/ui/input';

interface Row {
    invoiceNumber: string;
    payerName: string | null;
    providerLabel: string;
    totalAmount: string;
    paidAt: string | null;
}

interface Props {
    filters: { dari: string; sampai: string };
    total: number;
    count: number;
    byProvider: { label: string; total: number; count: number }[];
    payments: Row[];
    monthly: { bulan: string; label: string; total: number }[];
}

export default function ReportFinance({
    filters,
    total,
    count,
    byProvider,
    payments,
}: Props) {
    const apply = (next: Record<string, string>) =>
        router.get(
            finance().url,
            { ...filters, ...next },
            { preserveState: true, replace: true },
        );

    return (
        <>
            <Head title="Laporan — Keuangan" />

            <div className={layout.page}>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Laporan Keuangan</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Tagihan yang benar-benar lunas pada rentang ini.
                        </p>
                    </div>
                    <a
                        href={
                            exportMethod('keuangan', {
                                query: filters,
                            }).url
                        }
                        className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <Download className="size-4" aria-hidden />
                        Ekspor CSV
                    </a>
                </div>

                <ReportNav />

                <div className="flex flex-wrap items-center gap-3">
                    <Input
                        type="date"
                        aria-label="Dari tanggal"
                        value={filters.dari}
                        onChange={(e) => apply({ dari: e.target.value })}
                        className="w-40"
                    />
                    <span className={text.muted}>sampai</span>
                    <Input
                        type="date"
                        aria-label="Sampai tanggal"
                        value={filters.sampai}
                        onChange={(e) => apply({ sampai: e.target.value })}
                        className="w-40"
                    />
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <div className={`${surface.card} p-5`}>
                        <p className="text-2xl font-bold">
                            {formatRupiah(total)}
                        </p>
                        <p className={text.muted}>Total diterima</p>
                    </div>
                    <div className={`${surface.card} p-5`}>
                        <p className="text-2xl font-bold">{count}</p>
                        <p className={text.muted}>Tagihan lunas</p>
                    </div>
                    <div className={`${surface.card} p-5`}>
                        <p className={text.label}>Per metode</p>
                        <dl className="mt-2 space-y-1 text-sm">
                            {byProvider.length === 0 ? (
                                <p className={text.muted}>—</p>
                            ) : (
                                byProvider.map((item) => (
                                    <div
                                        key={item.label}
                                        className="flex justify-between gap-3"
                                    >
                                        <dt className="text-muted-foreground">
                                            {item.label}
                                        </dt>
                                        <dd className="font-medium">
                                            {formatRupiah(item.total)}
                                        </dd>
                                    </div>
                                ))
                            )}
                        </dl>
                    </div>
                </div>

                <DataTable
                    rows={payments}
                    rowKey={(row) => row.invoiceNumber}
                    empty="Belum ada pembayaran lunas pada rentang ini."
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
                        { header: 'Metode', cell: (row) => row.providerLabel },
                        {
                            header: 'Nominal',
                            cell: (row) => formatRupiah(row.totalAmount),
                        },
                        {
                            header: 'Lunas',
                            cell: (row) => row.paidAt ?? '—',
                        },
                    ]}
                />
            </div>
        </>
    );
}

ReportFinance.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
