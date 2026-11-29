import { Form, Head, Link, router } from '@inertiajs/react';
import { Download, ExternalLink } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { Flash } from '@/components/admin/flash';
import {
    CourseOutline,
    type Outline,
} from '@/components/participant/course-outline';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { show } from '@/routes/peserta/courses';
import { attachment, note, progress } from '@/routes/peserta/lessons';

interface LessonData {
    id: number;
    title: string;
    slug: string;
    type: string;
    typeLabel: string;
    content: string | null;
    videoProvider: string | null;
    videoUrl: string | null;
    externalUrl: string | null;
    hasAttachment: boolean;
    durationSeconds: number | null;
    isCompleted: boolean;
    lastPositionSeconds: number;
}

/**
 * Mengubah tautan tonton menjadi tautan sematan.
 *
 * Tautan yang ditempel admin hampir selalu tautan tonton biasa, dan
 * menyematkannya apa adanya ditolak kedua penyedia.
 */
function embedUrl(provider: string | null, url: string | null): string | null {
    if (!url) {
        return null;
    }

    try {
        const parsed = new URL(url);

        if (provider === 'youtube') {
            const id =
                parsed.searchParams.get('v') ??
                parsed.pathname.split('/').filter(Boolean).pop();

            return id ? `https://www.youtube-nocookie.com/embed/${id}` : null;
        }

        if (provider === 'vimeo') {
            const id = parsed.pathname.split('/').filter(Boolean).pop();

            return id ? `https://player.vimeo.com/video/${id}` : null;
        }
    } catch {
        return null;
    }

    return null;
}

export default function LessonPlayer({
    course,
    lesson,
    note: savedNote,
}: {
    course: Outline;
    lesson: LessonData;
    note: string | null;
}) {
    const video = useRef<HTMLVideoElement>(null);
    const embed = embedUrl(lesson.videoProvider, lesson.videoUrl);

    // Melanjutkan dari titik terakhir hanya mungkin pada video yang
    // diputar sendiri. YouTube dan Vimeo menyimpan posisinya di dalam
    // iframe masing-masing, dan membacanya menuntut pustaka JavaScript
    // mereka — skrip pihak ketiga tambahan yang belum dipasang.
    useEffect(() => {
        if (video.current && lesson.lastPositionSeconds > 0) {
            video.current.currentTime = lesson.lastPositionSeconds;
        }
    }, [lesson.lastPositionSeconds]);

    const savePosition = () => {
        if (!video.current) {
            return;
        }

        router.post(
            progress(lesson.id).url,
            { position_seconds: Math.floor(video.current.currentTime) },
            { preserveScroll: true, preserveState: true },
        );
    };

    const markComplete = () =>
        router.post(
            progress(lesson.id).url,
            { completed: true },
            { preserveScroll: true },
        );

    return (
        <>
            <Head title={lesson.title} />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <Link
                            href={show(course.slug)}
                            className={`${text.muted} hover:underline`}
                        >
                            {course.title}
                        </Link>
                        <h1 className={`mt-1 ${text.pageTitle}`}>
                            {lesson.title}
                        </h1>
                    </div>
                    <Button
                        onClick={markComplete}
                        disabled={lesson.isCompleted}
                        variant={lesson.isCompleted ? 'outline' : 'default'}
                    >
                        {lesson.isCompleted
                            ? 'Sudah Diselesaikan'
                            : 'Tandai Selesai'}
                    </Button>
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <div className="space-y-6">
                        <div className={`${surface.card} overflow-hidden`}>
                            {lesson.type === 'video' && embed && (
                                <div className="aspect-video w-full">
                                    <iframe
                                        src={embed}
                                        title={lesson.title}
                                        allowFullScreen
                                        allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture"
                                        className="size-full"
                                    />
                                </div>
                            )}

                            {lesson.type === 'video' && !embed && (
                                <video
                                    ref={video}
                                    controls
                                    onPause={savePosition}
                                    onEnded={markComplete}
                                    className="aspect-video w-full bg-black"
                                >
                                    <source src={lesson.videoUrl ?? ''} />
                                </video>
                            )}

                            {lesson.type === 'text' && lesson.content && (
                                <div
                                    className="prose prose-sm dark:prose-invert max-w-none p-6"
                                    // Isi disusun staf lewat panel admin,
                                    // bukan oleh peserta.
                                    dangerouslySetInnerHTML={{
                                        __html: lesson.content,
                                    }}
                                />
                            )}

                            {(lesson.type === 'link' ||
                                lesson.type === 'live') &&
                                lesson.externalUrl && (
                                    <div className="p-6">
                                        <p className={text.muted}>
                                            {lesson.type === 'live'
                                                ? 'Sesi langsung diadakan di tautan berikut.'
                                                : 'Materi pelajaran ini berada di tautan berikut.'}
                                        </p>
                                        <Button asChild className="mt-3">
                                            <a
                                                href={lesson.externalUrl}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                Buka {lesson.typeLabel}
                                                <ExternalLink
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                            </a>
                                        </Button>
                                    </div>
                                )}

                            {lesson.hasAttachment && (
                                <div className="border-t p-6">
                                    <Button asChild variant="outline">
                                        <a href={attachment(lesson.id).url}>
                                            <Download
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            Unduh lampiran
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </div>

                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Catatan Pribadi
                            </h2>
                            <p className={`mt-1 text-xs ${text.muted}`}>
                                Hanya Anda yang dapat melihatnya.
                            </p>

                            <Form
                                {...note.form(lesson.id)}
                                className="mt-3 space-y-3"
                                options={{ preserveScroll: true }}
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <textarea
                                            name="body"
                                            rows={6}
                                            defaultValue={savedNote ?? ''}
                                            placeholder="Tulis catatan Anda tentang pelajaran ini…"
                                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                        />
                                        {errors.body && (
                                            <p className="text-sm text-rose-600">
                                                {errors.body}
                                            </p>
                                        )}
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={processing}
                                        >
                                            Simpan Catatan
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>
                    </div>

                    <aside className={`${surface.card} h-fit p-5`}>
                        <p className={text.label}>Daftar isi</p>
                        <div className="mt-3">
                            <CourseOutline
                                outline={course}
                                activeSlug={lesson.slug}
                            />
                        </div>
                    </aside>
                </div>
            </div>
        </>
    );
}

LessonPlayer.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Kelas Saya', href: '/peserta/kelas' }]}>
        {page}
    </AppLayout>
);
