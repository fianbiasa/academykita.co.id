import { Head, Link } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import AppLayout from '@/layouts/app-layout';
import { layout, text } from '@/lib/theme';
import { show } from '@/routes/mentor/batches';

interface Row {
    id: number;
    code: string;
    title: string | null;
    schemeName: string | null;
    startDate: string;
    endDate: string;
    status: string;
    sessionsCount: number;
}

export default function MentorBatchIndex({ batches }: { batches: Row[] }) {
    return (
        <>
            <Head title="Batch Saya" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Batch Saya</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Hanya batch tempat Anda ditugaskan sebagai pengajar.
                    </p>
                </div>

                <DataTable
                    rows={batches}
                    rowKey={(row) => row.id}
                    empty="Belum ada batch yang ditugaskan kepada Anda."
                    columns={[
                        {
                            header: 'Kode',
                            cell: (row) => (
                                <Link
                                    href={show(row.id)}
                                    className="font-mono text-xs hover:underline"
                                >
                                    {row.code}
                                </Link>
                            ),
                        },
                        {
                            header: 'Pelatihan',
                            cell: (row) => row.schemeName ?? row.title ?? '-',
                        },
                        {
                            header: 'Jadwal',
                            cell: (row) =>
                                `${row.startDate} s.d. ${row.endDate}`,
                        },
                        {
                            header: 'Sesi',
                            cell: (row) => row.sessionsCount,
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.status}
                                    tone="neutral"
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

MentorBatchIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Batch Saya', href: '/mentor/batch' },
        ]}
    >
        {page}
    </AppLayout>
);
