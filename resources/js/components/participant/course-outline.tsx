import { Link } from '@inertiajs/react';
import { CheckCircle2, Circle, ClipboardList, Lock } from 'lucide-react';
import { text } from '@/lib/theme';
import { lesson as lessonRoute } from '@/routes/peserta/courses';
import { show as quizRoute } from '@/routes/peserta/quizzes';

export interface OutlineLesson {
    title: string;
    slug: string;
    typeLabel: string;
    durationSeconds: number | null;
    isPreview: boolean;
    isCompleted: boolean;
    isLocked: boolean;
}

export interface OutlineQuiz {
    id: number;
    title: string;
    typeLabel: string;
    questionCount: number;
    durationMinutes: number | null;
    passingScore: number | null;
    maxAttempts: number | null;
    attemptCount: number;
    isPassed: boolean;
    awaitsGrading: boolean;
}

export interface Outline {
    title: string;
    slug: string;
    requiresSequential: boolean;
    progressPercent: number;
    modules: {
        title: string;
        summary: string | null;
        lessons: OutlineLesson[];
        quizzes: OutlineQuiz[];
    }[];
    quizzes: OutlineQuiz[];
}

/**
 * Satu baris kuis di dalam daftar isi.
 *
 * Sampai 3 Desember 2026 kuis tidak muncul di mana pun pada layar
 * peserta: daftar isi hanya memuat pelajaran, dan halaman pengerjaannya
 * hanya terbuka bila alamatnya diketik sendiri. Soal yang sudah disusun
 * mentor karena itu tidak pernah terlihat.
 */
function BarisKuis({ kuis }: { kuis: OutlineQuiz }) {
    const keterangan = [
        `${kuis.questionCount} soal`,
        kuis.durationMinutes ? `${kuis.durationMinutes} menit` : null,
        kuis.attemptCount > 0 ? `${kuis.attemptCount}× dikerjakan` : null,
    ].filter(Boolean);

    return (
        <li>
            <Link
                href={quizRoute(kuis.id)}
                className="block rounded-md hover:bg-muted/60"
            >
                <span className="flex items-center gap-2.5 px-2.5 py-2 text-sm">
                    {kuis.isPassed ? (
                        <CheckCircle2
                            className="size-3.5 shrink-0 text-emerald-600"
                            aria-hidden
                        />
                    ) : (
                        <ClipboardList
                            className="size-3.5 shrink-0 text-muted-foreground"
                            aria-hidden
                        />
                    )}
                    <span className="min-w-0 flex-1">
                        <span className="block truncate">{kuis.title}</span>
                        <span className="block text-xs text-muted-foreground">
                            {keterangan.join(' · ')}
                        </span>
                    </span>
                    <span className="shrink-0 text-xs text-muted-foreground">
                        {kuis.awaitsGrading
                            ? 'Menunggu penilaian'
                            : kuis.isPassed
                              ? 'Lulus'
                              : kuis.typeLabel}
                    </span>
                </span>
            </Link>
        </li>
    );
}

/**
 * Daftar isi kelas, dipakai halaman ringkasan maupun pemutar.
 *
 * Pelajaran terkunci sengaja tetap terlihat: peserta perlu tahu apa yang
 * menunggu di depan, dan menyembunyikannya membuat kelas tampak lebih
 * pendek daripada yang sebenarnya.
 */
export function CourseOutline({
    outline,
    activeSlug,
}: {
    outline: Outline;
    activeSlug?: string;
}) {
    return (
        <div className="space-y-5">
            {outline.modules.map((module) => (
                <section key={module.title}>
                    <h3 className={text.sectionTitle}>{module.title}</h3>
                    {module.summary && (
                        <p className={`mt-1 text-xs ${text.muted}`}>
                            {module.summary}
                        </p>
                    )}

                    <ul className="mt-2 space-y-1">
                        {module.lessons.map((item) => {
                            const active = item.slug === activeSlug;
                            const row = (
                                <span
                                    className={`flex items-center gap-2.5 rounded-md px-2.5 py-2 text-sm ${
                                        active ? 'bg-muted font-medium' : ''
                                    } ${item.isLocked ? 'text-muted-foreground' : ''}`}
                                >
                                    {item.isLocked ? (
                                        <Lock
                                            className="size-3.5 shrink-0"
                                            aria-hidden
                                        />
                                    ) : item.isCompleted ? (
                                        <CheckCircle2
                                            className="size-3.5 shrink-0 text-emerald-600"
                                            aria-hidden
                                        />
                                    ) : (
                                        <Circle
                                            className="size-3.5 shrink-0 text-muted-foreground"
                                            aria-hidden
                                        />
                                    )}
                                    <span className="min-w-0 flex-1 truncate">
                                        {item.title}
                                    </span>
                                    <span className="shrink-0 text-xs text-muted-foreground">
                                        {item.typeLabel}
                                    </span>
                                </span>
                            );

                            return (
                                <li key={item.slug}>
                                    {item.isLocked ? (
                                        <span
                                            title="Selesaikan pelajaran sebelumnya untuk membukanya"
                                            className="block cursor-not-allowed opacity-60"
                                        >
                                            {row}
                                        </span>
                                    ) : (
                                        <Link
                                            href={lessonRoute([
                                                outline.slug,
                                                item.slug,
                                            ])}
                                            className="block hover:bg-muted/60"
                                        >
                                            {row}
                                        </Link>
                                    )}
                                </li>
                            );
                        })}

                        {module.quizzes?.map((kuis) => (
                            <BarisKuis key={`kuis-${kuis.id}`} kuis={kuis} />
                        ))}
                    </ul>
                </section>
            ))}

            {outline.quizzes?.length > 0 && (
                <section>
                    <h3 className={text.sectionTitle}>Kuis & Ujian</h3>
                    <ul className="mt-2 space-y-1">
                        {outline.quizzes.map((kuis) => (
                            <BarisKuis key={`kuis-${kuis.id}`} kuis={kuis} />
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
