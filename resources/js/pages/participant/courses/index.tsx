import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Clock } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { show } from '@/routes/peserta/courses';

interface Row {
    title: string;
    slug: string;
    thumbnailPath: string | null;
    level: string;
    estimatedMinutes: number | null;
    progressPercent: number;
    isCompleted: boolean;
    hasExpired: boolean;
    expiresAt: string | null;
}

export default function ParticipantCourseIndex({
    courses,
}: {
    courses: Row[];
}) {
    return (
        <>
            <Head title="Kelas Saya" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Kelas Saya</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Kelas online yang terbuka untuk Anda.
                    </p>
                </div>

                {courses.length === 0 ? (
                    <EmptyState
                        title="Belum ada kelas"
                        description="Kelas online terbuka otomatis setelah pendaftaran pelatihan Anda diverifikasi."
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {courses.map((course) => (
                            <Link
                                key={course.slug}
                                href={show(course.slug)}
                                className={`${surface.card} flex gap-4 p-4 transition hover:border-kita-green-500`}
                            >
                                <MediaImage
                                    path={course.thumbnailPath}
                                    alt={course.title}
                                    width={120}
                                    height={80}
                                    className="size-20 shrink-0 rounded-lg object-cover"
                                    fallback="Kelas"
                                />

                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold">
                                        {course.title}
                                    </p>
                                    <p
                                        className={`mt-0.5 text-xs ${text.muted}`}
                                    >
                                        {course.level}
                                        {course.estimatedMinutes !== null &&
                                            ` · ±${course.estimatedMinutes} menit`}
                                    </p>

                                    <div className="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full rounded-full bg-kita-green-500"
                                            style={{
                                                width: `${course.progressPercent}%`,
                                            }}
                                        />
                                    </div>

                                    <p className="mt-1.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                                        {course.isCompleted && (
                                            <CheckCircle2
                                                className="size-3.5 text-emerald-600"
                                                aria-hidden
                                            />
                                        )}
                                        {course.progressPercent}% selesai
                                        {course.hasExpired && (
                                            <span className="ml-1 text-rose-600">
                                                · masa akses berakhir
                                            </span>
                                        )}
                                        {!course.hasExpired &&
                                            course.expiresAt && (
                                                <span className="ml-1 flex items-center gap-1">
                                                    <Clock
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    s.d. {course.expiresAt}
                                                </span>
                                            )}
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ParticipantCourseIndex.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Kelas Saya', href: '/peserta/kelas' }]}>
        {page}
    </AppLayout>
);
