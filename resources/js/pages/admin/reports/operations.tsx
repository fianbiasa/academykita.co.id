import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { DataTable } from '@/components/admin/data-table';
import { ReportNav } from '@/components/admin/report-nav';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { layout, text } from '@/lib/theme';
import { exportMethod } from '@/routes/admin/reports';

interface BatchRow {
    code: string;
    schemeName: string;
    startDate: string;
    statusLabel: string;
    participants: number;
    attendancePercent: number | null;
    attendanceCounted: number;
    certificates: number;
    graduationPercent: number;
}

interface MentorRow {
    name: string;
    email: string;
    batches: number;
    sessions: number;
}

export default function ReportOperations({
    batches,
    mentors,
}: {
    batches: BatchRow[];
    mentors: MentorRow[];
}) {
    return (
        <>
            <Head title="Laporan — Operasional" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Laporan Operasional</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Kelulusan, kehadiran, dan beban mengajar.
                    </p>
                </div>

                <ReportNav />

                <section className="space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className={text.sectionTitle}>Rekap per batch</h2>
                        <a
                            href={exportMethod('operasional').url}
                            className="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted"
                        >
                            <Download className="size-3.5" aria-hidden />
                            Ekspor CSV
                        </a>
                    </div>

                    <DataTable
                        rows={batches}
                        rowKey={(row) => row.code}
                        empty="Belum ada batch."
                        columns={[
                            {
                                header: 'Batch',
                                cell: (row) => (
                                    <div>
                                        <p className={text.mono}>{row.code}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {row.schemeName}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                header: 'Mulai',
                                cell: (row) => formatDate(row.startDate),
                            },
                            {
                                header: 'Peserta',
                                cell: (row) => row.participants,
                            },
                            {
                                header: 'Kehadiran',
                                cell: (row) =>
                                    row.attendancePercent === null ? (
                                        <span className="text-xs text-muted-foreground">
                                            Belum direkam
                                        </span>
                                    ) : (
                                        `${row.attendancePercent}% · ${row.attendanceCounted} peserta`
                                    ),
                            },
                            {
                                header: 'Sertifikat',
                                cell: (row) =>
                                    `${row.certificates} (${row.graduationPercent}%)`,
                            },
                            {
                                header: 'Status',
                                cell: (row) => row.statusLabel,
                            },
                        ]}
                    />
                </section>

                <section className="space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className={text.sectionTitle}>Beban mengajar</h2>
                        <a
                            href={exportMethod('mentor').url}
                            className="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted"
                        >
                            <Download className="size-3.5" aria-hidden />
                            Ekspor CSV
                        </a>
                    </div>

                    <DataTable
                        rows={mentors}
                        rowKey={(row) => row.email}
                        empty="Belum ada mentor terdaftar."
                        columns={[
                            {
                                header: 'Mentor',
                                cell: (row) => (
                                    <div>
                                        <p className="font-medium">
                                            {row.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {row.email}
                                        </p>
                                    </div>
                                ),
                            },
                            {
                                header: 'Batch diampu',
                                cell: (row) => row.batches,
                            },
                            {
                                header: 'Sesi mengajar',
                                cell: (row) => row.sessions,
                            },
                        ]}
                    />
                </section>
            </div>
        </>
    );
}

ReportOperations.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
