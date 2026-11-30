import { Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
import { register } from '@/routes';
import { show } from '@/routes/courses';

/**
 * Mengubah tautan tonton menjadi tautan sematan.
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

export default function CoursePreview({
    course,
    lesson,
}: {
    course: { title: string; slug: string };
    lesson: {
        title: string;
        type: string;
        typeLabel: string;
        content: string | null;
        videoProvider: string | null;
        videoUrl: string | null;
        externalUrl: string | null;
    };
}) {
    const { t } = useTranslation();
    const embed = embedUrl(lesson.videoProvider, lesson.videoUrl);

    return (
        <div className="mx-auto max-w-4xl px-4 py-12">
            <nav
                aria-label={t('post.breadcrumb')}
                className="text-xs text-kita-navy-500"
            >
                <Link href={show(course.slug)} className="hover:underline">
                    {course.title}
                </Link>
                <span className="mx-1.5">/</span>
                <span>{t('preview.breadcrumb_label')}</span>
            </nav>

            <h1 className="mt-3 text-2xl font-extrabold tracking-tight text-kita-navy-900">
                {lesson.title}
            </h1>
            <p className="mt-1 text-sm text-kita-navy-500">
                {t('preview.lesson_caption', { type: lesson.typeLabel })}
            </p>

            <div className="mt-6 overflow-hidden rounded-xl border">
                {embed && (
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

                {lesson.type === 'text' && lesson.content && (
                    <div
                        className="prose prose-sm max-w-none p-6"
                        // Disusun staf lewat panel admin.
                        dangerouslySetInnerHTML={{ __html: lesson.content }}
                    />
                )}

                {lesson.externalUrl && (
                    <div className="p-6">
                        <Button asChild variant="outline">
                            <a
                                href={lesson.externalUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {t('preview.open_external', {
                                    type: lesson.typeLabel,
                                })}
                                <ExternalLink
                                    className="size-3.5"
                                    aria-hidden
                                />
                            </a>
                        </Button>
                    </div>
                )}
            </div>

            <div className="mt-8 rounded-xl border border-kita-green-200 bg-kita-green-50 p-5 text-center">
                <p className="font-semibold text-kita-navy-900">
                    {t('preview.cta_title')}
                </p>
                <p className="mt-1 text-sm text-kita-navy-600">
                    {t('preview.cta_lead')}
                </p>
                <Button asChild className="mt-4">
                    <Link href={register()}>{t('nav.register')}</Link>
                </Button>
            </div>
        </div>
    );
}

CoursePreview.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
