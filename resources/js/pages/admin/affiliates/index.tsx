import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { create, edit, index } from '@/routes/admin/affiliates';
import { index as ratesIndex } from '@/routes/admin/affiliates/rates';
import { index as payoutsIndex } from '@/routes/admin/affiliates/payouts';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Row {
    id: number;
    code: string;
    name: string | null;
    email: string | null;
    businessName: string | null;
    commissionRate: string | null;
    status: string;
    statusLabel: string;
    referralsCount: number;
    pendingSum: string;
    maturedSum: string;
    paidSum: string;
}

interface Props {
    affiliates: Paginated<Row>;
    filters: { cari: string };
    defaultRate: string;
}

export default function AffiliateIndex({
    affiliates,
    filters,
    defaultRate,
}: Props) {
    const [search, setSearch] = useState(filters.cari ?? '');

    const submitSearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(
            index().url,
            { cari: search || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Afiliasi" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Afiliasi</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Mitra yang merujuk peserta · tarif bawaan{' '}
                            {defaultRate}%
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={ratesIndex()}>Tarif per Skema</Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={payoutsIndex()}>Pencairan</Link>
                        </Button>
                        <Button asChild>
                            <Link href={create()}>Tambah Afiliat</Link>
                        </Button>
                    </div>
                </div>

                <form onSubmit={submitSearch} className="flex max-w-md gap-2">
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari kode, nama, atau usaha"
                    />
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                <DataTable
                    rows={affiliates.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada afiliat. Program ini khusus undangan — buat akunnya dari tombol Tambah Afiliat."
                    columns={[
                        {
                            header: 'Afiliat',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.businessName ?? row.email}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Kode',
                            cell: (row) => (
                                <span className="font-mono text-xs">
                                    {row.code}
                                </span>
                            ),
                        },
                        {
                            header: 'Tarif',
                            cell: (row) =>
                                row.commissionRate
                                    ? `${row.commissionRate}%`
                                    : `${defaultRate}% (bawaan)`,
                        },
                        {
                            header: 'Rujukan',
                            cell: (row) => `${row.referralsCount}`,
                        },
                        {
                            header: 'Masa tahan',
                            cell: (row) => formatRupiah(row.pendingSum),
                        },
                        {
                            header: 'Siap cair',
                            cell: (row) => (
                                <span className="font-medium text-kita-green-700">
                                    {formatRupiah(row.maturedSum)}
                                </span>
                            ),
                        },
                        {
                            header: 'Sudah dibayar',
                            cell: (row) => formatRupiah(row.paidSum),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={
                                        row.status === 'active'
                                            ? 'success'
                                            : 'neutral'
                                    }
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <Link
                                    href={edit(row.id)}
                                    className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                >
                                    Ubah
                                </Link>
                            ),
                        },
                    ]}
                />

                <Pagination meta={affiliates} />
            </div>
        </>
    );
}

AffiliateIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Afiliasi', href: '/admin/afiliasi' },
        ]}
    >
        {page}
    </AppLayout>
);
