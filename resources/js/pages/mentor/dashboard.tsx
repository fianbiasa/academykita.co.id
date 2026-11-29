import { Head, Link } from '@inertiajs/react';
import { CalendarDays, ClipboardCheck, Layers } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import {
    index as batchesIndex,
    show as batchShow,
} from '@/routes/mentor/batches';

interface SessionRow {
    id: number;
    batchId: number;
    batchCode: string | null;
    title: string;
    date: string;
    startTime: string;
    isToday: boolean;
}

export default function MentorDashboard({
    upcomingSessions,
    batchCount,
    awaitingGrading,
}: {
    upcomingSessions: SessionRow[];
    batchCount: number;
    awaitingGrading: number;
}) {
    return (
        <>
            <Head title="Dashboard Mentor" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Dashboard Mentor</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Sesi mengajar Anda sepekan ke depan.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Link
                        href={batchesIndex()}
                        className={`${surface.card} p-4`}
                    >
                        <Layers
                            className="size-4 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-2 text-2xl font-bold">{batchCount}</p>
                        <p className={text.muted}>Batch yang diampu</p>
                    </Link>
                    <div className={`${surface.card} p-4`}>
                        <CalendarDays
                            className="size-4 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-2 text-2xl font-bold">
                            {upcomingSessions.length}
                        </p>
                        <p className={text.muted}>Sesi sepekan ke depan</p>
                    </div>
                    <div className={`${surface.card} p-4`}>
                        <ClipboardCheck
                            className="size-4 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-2 text-2xl font-bold">
                            {awaitingGrading}
                        </p>
                        <p className={text.muted}>Kuis menunggu penilaian</p>
                    </div>
                </div>

                <section className={`${surface.card} p-5`}>
                    <h2 className={text.sectionTitle}>Jadwal Terdekat</h2>

                    {upcomingSessions.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState
                                title="Tidak ada sesi terjadwal"
                                description="Sesi mengajar Anda untuk sepekan ke depan akan tampil di sini."
                            />
                        </div>
                    ) : (
                        <ul className="mt-3 divide-y">
                            {upcomingSessions.map((session) => (
                                <li
                                    key={session.id}
                                    className="flex flex-wrap items-center gap-3 py-2.5 text-sm"
                                >
                                    <span className="w-28 shrink-0 text-muted-foreground">
                                        {session.date}
                                    </span>
                                    <span className="w-16 shrink-0 text-muted-foreground">
                                        {session.startTime}
                                    </span>
                                    <Link
                                        href={batchShow(session.batchId)}
                                        className="min-w-0 flex-1 font-medium hover:underline"
                                    >
                                        {session.title}
                                    </Link>
                                    <span className="text-xs text-muted-foreground">
                                        {session.batchCode}
                                    </span>
                                    {session.isToday && (
                                        <span className="rounded-full bg-kita-green-100 px-2 py-0.5 text-xs font-medium text-kita-green-800">
                                            Hari ini
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

MentorDashboard.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/mentor' }]}>
        {page}
    </AppLayout>
);
