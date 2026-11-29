import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/admin/data-table';
import AppLayout from '@/layouts/app-layout';
import { layout, text } from '@/lib/theme';
import { show } from '@/routes/mentor/grading';

interface Row {
    id: number;
    quizTitle: string | null;
    participantName: string | null;
    attemptNumber: number;
    submittedAt: string | null;
    pendingCount: number;
}

export default function GradingIndex({ attempts }: { attempts: Row[] }) {
    return (
        <>
            <Head title="Penilaian" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Penilaian Esai</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Percobaan yang masih menunggu penilaian Anda. Nilai
                        kelulusannya ditahan sampai seluruh esai dinilai.
                    </p>
                </div>

                <DataTable
                    rows={attempts}
                    rowKey={(row) => row.id}
                    empty="Tidak ada yang menunggu penilaian."
                    columns={[
                        {
                            header: 'Peserta',
                            cell: (row) => (
                                <Link
                                    href={show(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.participantName}
                                </Link>
                            ),
                        },
                        { header: 'Kuis', cell: (row) => row.quizTitle },
                        {
                            header: 'Percobaan',
                            cell: (row) => `ke-${row.attemptNumber}`,
                        },
                        {
                            header: 'Dikumpulkan',
                            cell: (row) => row.submittedAt,
                        },
                        {
                            header: 'Menunggu',
                            cell: (row) => `${row.pendingCount} esai`,
                        },
                    ]}
                />
            </div>
        </>
    );
}

GradingIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Penilaian', href: '/mentor/penilaian' },
        ]}
    >
        {page}
    </AppLayout>
);
