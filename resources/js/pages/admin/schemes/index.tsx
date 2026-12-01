import { Head, Link, router } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { create, destroy, edit, index } from '@/routes/admin/schemes';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';
import { SearchField } from '@/components/admin/search-field';

interface Row {
    id: number;
    code: string;
    name: string;
    slug: string;
    fieldName: string | null;
    certificationBody: string;
    basePrice: string | null;
    isPublished: boolean;
    isFeatured: boolean;
}

export default function SchemeAdminIndex({
    schemes,
    filters,
}: {
    schemes: Paginated<Row>;
    filters: { cari: string };
}) {
    return (
        <>
            <Head title="Skema Pelatihan" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Skema Pelatihan</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {schemes.total} skema terdaftar
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>Tambah Skema</Link>
                    </Button>
                </div>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        const value = new FormData(event.currentTarget).get(
                            'cari',
                        );
                        router.get(
                            index().url,
                            { cari: value || undefined },
                            { preserveState: true },
                        );
                    }}
                    className="max-w-sm"
                >
                    <SearchField
                        name="cari"
                        defaultValue={filters.cari}
                        placeholder="Cari nama atau kode"
                    />
                </form>

                <DataTable
                    rows={schemes.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada skema pelatihan."
                    columns={[
                        {
                            header: 'Kode',
                            cell: (row) => (
                                <span className="font-mono text-xs">
                                    {row.code}
                                </span>
                            ),
                        },
                        {
                            header: 'Nama',
                            cell: (row) => (
                                <Link
                                    href={edit(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.name}
                                </Link>
                            ),
                        },
                        {
                            header: 'Bidang',
                            cell: (row) => row.fieldName ?? '-',
                        },
                        {
                            header: 'Sertifikasi',
                            cell: (row) => row.certificationBody,
                        },
                        {
                            header: 'Harga',
                            cell: (row) => formatRupiah(row.basePrice),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <div className="flex gap-1.5">
                                    <StatusBadge
                                        label={
                                            row.isPublished ? 'Terbit' : 'Draf'
                                        }
                                        tone={
                                            row.isPublished
                                                ? 'success'
                                                : 'neutral'
                                        }
                                    />
                                    {row.isFeatured && (
                                        <StatusBadge
                                            label="Unggulan"
                                            tone="warning"
                                        />
                                    )}
                                </div>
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
                                                    `Arsipkan skema "${row.name}"?`,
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

                <Pagination meta={schemes} />
            </div>
        </>
    );
}

SchemeAdminIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Skema Pelatihan', href: '/admin/skema' },
        ]}
    >
        {page}
    </AppLayout>
);
