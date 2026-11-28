import { Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { index as batchesIndex } from '@/routes/admin/batches';
import { index as inquiriesIndex } from '@/routes/admin/inquiries';
import { index as messagesIndex } from '@/routes/admin/messages';

interface Props {
    stats: {
        openBatches: number;
        runningBatches: number;
        newInquiries: number;
        newMessages: number;
        publishedSchemes: number;
        draftPosts: number;
    };
    startingSoon: {
        code: string;
        schemeName: string;
        startDate: string;
        quota: number;
        status: string;
    }[];
    underMinimum: {
        code: string;
        schemeName: string;
        startDate: string;
        minParticipants: number;
    }[];
    recentInquiries: {
        id: number;
        companyName: string;
        contactName: string;
        participantCount: number | null;
        status: string;
        createdAt: string | null;
    }[];
}

export default function AdminDashboard({
    stats,
    startingSoon,
    underMinimum,
    recentInquiries,
}: Props) {
    const cards = [
        {
            label: 'Batch dibuka',
            value: stats.openBatches,
            href: batchesIndex({ query: { status: 'open' } }),
        },
        {
            label: 'Batch berjalan',
            value: stats.runningBatches,
            href: batchesIndex({ query: { status: 'running' } }),
        },
        {
            label: 'Permintaan korporat baru',
            value: stats.newInquiries,
            href: inquiriesIndex({ query: { status: 'new' } }),
        },
        {
            label: 'Pesan belum dibaca',
            value: stats.newMessages,
            href: messagesIndex({ query: { status: 'new' } }),
        },
    ];

    return (
        <>
            <Head title="Dashboard Operasional" />

            <div className="flex flex-col gap-6 p-4">
                <Flash />

                <div>
                    <h1 className="text-xl font-semibold">
                        Dashboard Operasional
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Ringkasan yang perlu ditindaklanjuti hari ini.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((card) => (
                        <Link
                            key={card.label}
                            href={card.href}
                            className="rounded-xl border p-5 transition-colors hover:border-foreground/20"
                        >
                            <p className="text-sm text-muted-foreground">
                                {card.label}
                            </p>
                            <p className="mt-2 text-3xl font-bold">
                                {card.value}
                            </p>
                        </Link>
                    ))}
                </div>

                <section>
                    <h2 className="mb-3 text-base font-semibold">
                        Batch dimulai dalam 7 hari
                    </h2>
                    <DataTable
                        rows={startingSoon}
                        rowKey={(row) => row.code}
                        empty="Tidak ada batch yang dimulai minggu ini."
                        columns={[
                            {
                                header: 'Kode',
                                cell: (row) => (
                                    <span className="font-mono text-xs">
                                        {row.code}
                                    </span>
                                ),
                            },
                            { header: 'Skema', cell: (row) => row.schemeName },
                            {
                                header: 'Mulai',
                                cell: (row) => formatDate(row.startDate),
                            },
                            { header: 'Kuota', cell: (row) => row.quota },
                            {
                                header: 'Status',
                                cell: (row) => (
                                    <StatusBadge label={row.status} />
                                ),
                            },
                        ]}
                    />
                </section>

                {underMinimum.length > 0 && (
                    <section>
                        <h2 className="mb-3 text-base font-semibold">
                            Perlu perhatian: belum tentu memenuhi peserta
                            minimum
                        </h2>
                        <DataTable
                            rows={underMinimum}
                            rowKey={(row) => row.code}
                            empty=""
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
                                    header: 'Skema',
                                    cell: (row) => row.schemeName,
                                },
                                {
                                    header: 'Mulai',
                                    cell: (row) => formatDate(row.startDate),
                                },
                                {
                                    header: 'Minimum',
                                    cell: (row) =>
                                        `${row.minParticipants} peserta`,
                                },
                            ]}
                        />
                    </section>
                )}

                <section>
                    <h2 className="mb-3 text-base font-semibold">
                        Permintaan korporat terbaru
                    </h2>
                    <DataTable
                        rows={recentInquiries}
                        rowKey={(row) => row.id}
                        empty="Belum ada permintaan korporat yang menunggu."
                        columns={[
                            {
                                header: 'Perusahaan',
                                cell: (row) => row.companyName,
                            },
                            { header: 'PIC', cell: (row) => row.contactName },
                            {
                                header: 'Peserta',
                                cell: (row) => row.participantCount ?? '-',
                            },
                            {
                                header: 'Status',
                                cell: (row) => (
                                    <StatusBadge
                                        label={row.status}
                                        tone="warning"
                                    />
                                ),
                            },
                            {
                                header: 'Masuk',
                                cell: (row) => formatDate(row.createdAt),
                            },
                        ]}
                    />
                </section>
            </div>
        </>
    );
}

AdminDashboard.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/admin' }]}>
        {page}
    </AppLayout>
);
