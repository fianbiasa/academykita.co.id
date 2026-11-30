import { Head, Link, router } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { builder, create, destroy, edit, index } from '@/routes/admin/courses';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';

interface Row {
    id: number;
    title: string;
    slug: string;
    schemeName: string | null;
    level: string;
    accessType: string;
    price: string | null;
    modulesCount: number;
    enrollmentsCount: number;
    isPublished: boolean;
}

export default function CourseAdminIndex({
    courses,
    filters,
}: {
    courses: Paginated<Row>;
    filters: { cari: string };
}) {
    return (
        <>
            <Head title="Kelas Online" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Kelas Online</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {courses.total} kelas terdaftar
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={create()}>Tambah Kelas</Link>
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
                    <Input
                        name="cari"
                        defaultValue={filters.cari}
                        placeholder="Cari judul kelas"
                    />
                </form>

                <DataTable
                    rows={courses.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada kelas online."
                    columns={[
                        {
                            header: 'Judul',
                            cell: (row) => (
                                <Link
                                    href={edit(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.title}
                                </Link>
                            ),
                        },
                        {
                            header: 'Skema',
                            cell: (row) => row.schemeName ?? 'Berdiri sendiri',
                        },
                        { header: 'Tingkat', cell: (row) => row.level },
                        {
                            header: 'Akses',
                            cell: (row) => (
                                <span>
                                    {row.accessType}
                                    {row.price && (
                                        <span className="ml-1.5 text-xs text-muted-foreground">
                                            {formatRupiah(row.price)}
                                        </span>
                                    )}
                                </span>
                            ),
                        },
                        {
                            header: 'Isi',
                            cell: (row) => `${row.modulesCount} modul`,
                        },
                        {
                            header: 'Peserta',
                            cell: (row) => row.enrollmentsCount,
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.isPublished ? 'Terbit' : 'Draf'}
                                    tone={
                                        row.isPublished ? 'success' : 'neutral'
                                    }
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-2">
                                    <Link
                                        href={builder(row.id)}
                                        className="text-sm hover:underline"
                                    >
                                        Susun
                                    </Link>
                                    <Link
                                        href={edit(row.id)}
                                        className="text-sm hover:underline"
                                    >
                                        Ubah
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Arsipkan kelas "${row.title}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy(row.id).url,
                                                );
                                            }
                                        }}
                                        className="text-sm text-rose-600 hover:underline"
                                    >
                                        Arsipkan
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />

                <Pagination meta={courses} />
            </div>
        </>
    );
}

CourseAdminIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Kelas Online', href: '/admin/kelas' },
        ]}
    >
        {page}
    </AppLayout>
);
