import { Link } from '@inertiajs/react';
import { CheckCircle2, Circle, Lock } from 'lucide-react';
import { text } from '@/lib/theme';
import { lesson as lessonRoute } from '@/routes/peserta/courses';

export interface OutlineLesson {
    title: string;
    slug: string;
    typeLabel: string;
    durationSeconds: number | null;
    isPreview: boolean;
    isCompleted: boolean;
    isLocked: boolean;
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
    }[];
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
                    </ul>
                </section>
            ))}
        </div>
    );
}
