import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { edit as editBank } from '@/routes/affiliate/bank';
import { store as storePayout } from '@/routes/affiliate/payouts';
import type { Paginated } from '@/types/public';

interface Commission {
    id: number;
    item: string;
    baseAmount: string;
    rate: string;
    amount: string;
    status: string;
    statusLabel: string;
    maturesAt: string | null;
    cancelledReason: string | null;
    createdAt: string | null;
}

interface Props {
    affiliate: {
        code: string;
        businessName: string | null;
        status: string;
        statusLabel: string;
        referralUrl: string;
        effectiveRate: string;
        hasBankDetails: boolean;
    };
    balance: {
        pending: string;
        matured: string;
        paid: string;
        cancelled: string;
        minimum: string;
        holdDays: string;
    };
    commissions: Paginated<Commission>;
    payouts: {
        reference: string;
        grossAmount: string;
        taxAmount: string;
        netAmount: string;
        status: string;
        statusLabel: string;
        requestedAt: string | null;
        proofPath: string | null;
    }[];
}

export default function AffiliateDashboard({
    affiliate,
    balance,
    commissions,
    payouts: riwayat,
}: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [disalin, setDisalin] = useState(false);

    const salin = async () => {
        try {
            await navigator.clipboard.writeText(affiliate.referralUrl);
            setDisalin(true);
            setTimeout(() => setDisalin(false), 2000);
        } catch {
            // Peramban yang menolak akses papan klip: tautannya tetap
            // terlihat lengkap di layar untuk disalin manual.
            setDisalin(false);
        }
    };

    const bisaCair =
        Number.parseFloat(balance.matured) >=
        Number.parseFloat(balance.minimum);

    return (
        <>
            <Head title="Afiliasi" />

            <div className="flex flex-col gap-6 p-4">
                <Flash />

                {errors.payout && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                        {errors.payout}
                    </p>
                )}

                {affiliate.status !== 'active' && (
                    <p className="rounded-md bg-amber-100 px-4 py-3 text-sm text-amber-900">
                        Akun afiliat Anda sedang ditangguhkan. Rujukan baru
                        tidak dicatat, tetapi komisi yang sudah menjadi hak Anda
                        tetap dapat dicairkan.
                    </p>
                )}

                <div>
                    <h1 className="text-xl font-semibold">Program Afiliasi</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {affiliate.businessName ?? 'Mitra KITA'} · tarif komisi
                        Anda {affiliate.effectiveRate}%
                    </p>
                </div>

                <section className="rounded-xl border bg-kita-navy-50 p-5">
                    <h2 className="text-sm font-semibold">Tautan rujukan</h2>
                    <p className="mt-2 font-mono text-sm break-all">
                        {affiliate.referralUrl}
                    </p>
                    <div className="mt-3 flex flex-wrap items-center gap-3">
                        <Button type="button" onClick={salin}>
                            {disalin ? 'Tersalin' : 'Salin Tautan'}
                        </Button>
                        <p className="text-xs text-muted-foreground">
                            Tambahkan <code>?ref={affiliate.code}</code> ke
                            alamat halaman mana pun untuk merujuk ke halaman itu
                            langsung.
                        </p>
                    </div>
                </section>

                <div className="grid gap-4 sm:grid-cols-4">
                    <div className="rounded-xl border p-4">
                        <p className="text-xs text-muted-foreground">
                            Masa tahan ({balance.holdDays} hari)
                        </p>
                        <p className="mt-1 text-lg font-semibold">
                            {formatRupiah(balance.pending)}
                        </p>
                    </div>
                    <div className="rounded-xl border border-kita-green-500 p-4">
                        <p className="text-xs text-muted-foreground">
                            Siap dicairkan
                        </p>
                        <p className="mt-1 text-lg font-semibold text-kita-green-700">
                            {formatRupiah(balance.matured)}
                        </p>
                    </div>
                    <div className="rounded-xl border p-4">
                        <p className="text-xs text-muted-foreground">
                            Sudah dibayar
                        </p>
                        <p className="mt-1 text-lg font-semibold">
                            {formatRupiah(balance.paid)}
                        </p>
                    </div>
                    <div className="rounded-xl border p-4">
                        <p className="text-xs text-muted-foreground">
                            Dibatalkan
                        </p>
                        <p className="mt-1 text-lg font-semibold">
                            {formatRupiah(balance.cancelled)}
                        </p>
                    </div>
                </div>

                <section className="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-5">
                    <div>
                        <h2 className="text-sm font-semibold">
                            Pencairan komisi
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Minimum {formatRupiah(balance.minimum)}. Komisi
                            melewati masa tahan {balance.holdDays} hari sejak
                            pendaftaran diverifikasi — selama itu, pembatalan
                            peserta masih menggugurkannya.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={editBank()}>
                                {affiliate.hasBankDetails
                                    ? 'Ubah Rekening'
                                    : 'Isi Rekening'}
                            </Link>
                        </Button>
                        <Form {...storePayout.form()}>
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    disabled={processing || !bisaCair}
                                >
                                    Ajukan Pencairan
                                </Button>
                            )}
                        </Form>
                    </div>
                </section>

                <section className="space-y-3">
                    <h2 className="text-sm font-semibold">Riwayat komisi</h2>
                    <DataTable
                        rows={commissions.data}
                        rowKey={(row) => row.id}
                        empty="Belum ada komisi. Bagikan tautan rujukan Anda untuk memulai."
                        columns={[
                            { header: 'Tanggal', cell: (row) => row.createdAt },
                            { header: 'Item', cell: (row) => row.item },
                            {
                                header: 'Dasar',
                                cell: (row) => formatRupiah(row.baseAmount),
                            },
                            { header: 'Tarif', cell: (row) => `${row.rate}%` },
                            {
                                header: 'Komisi',
                                cell: (row) => (
                                    <span className="font-medium">
                                        {formatRupiah(row.amount)}
                                    </span>
                                ),
                            },
                            {
                                header: 'Status',
                                cell: (row) => (
                                    <div>
                                        <StatusBadge
                                            label={row.statusLabel}
                                            tone={
                                                row.status === 'matured'
                                                    ? 'success'
                                                    : row.status === 'cancelled'
                                                      ? 'danger'
                                                      : row.status === 'paid'
                                                        ? 'info'
                                                        : 'warning'
                                            }
                                        />
                                        {row.status === 'pending' && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                matang {row.maturesAt}
                                            </p>
                                        )}
                                        {row.cancelledReason && (
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {row.cancelledReason}
                                            </p>
                                        )}
                                    </div>
                                ),
                            },
                        ]}
                    />
                    <Pagination meta={commissions} />
                </section>

                {riwayat.length > 0 && (
                    <section className="space-y-3">
                        <h2 className="text-sm font-semibold">
                            Riwayat pencairan
                        </h2>
                        <DataTable
                            rows={riwayat}
                            rowKey={(row) => row.reference}
                            empty="Belum ada pencairan."
                            columns={[
                                {
                                    header: 'Nomor',
                                    cell: (row) => (
                                        <span className="font-mono text-xs">
                                            {row.reference}
                                        </span>
                                    ),
                                },
                                {
                                    header: 'Diajukan',
                                    cell: (row) => row.requestedAt,
                                },
                                {
                                    header: 'Bruto',
                                    cell: (row) =>
                                        formatRupiah(row.grossAmount),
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
                                    cell: (row) => formatRupiah(row.netAmount),
                                },
                                {
                                    header: 'Status',
                                    cell: (row) => (
                                        <StatusBadge
                                            label={row.statusLabel}
                                            tone={
                                                row.status === 'paid'
                                                    ? 'success'
                                                    : row.status === 'rejected'
                                                      ? 'danger'
                                                      : 'warning'
                                            }
                                        />
                                    ),
                                },
                            ]}
                        />
                    </section>
                )}
            </div>
        </>
    );
}

AffiliateDashboard.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Afiliasi', href: '/afiliasi' },
        ]}
    >
        {page}
    </AppLayout>
);
