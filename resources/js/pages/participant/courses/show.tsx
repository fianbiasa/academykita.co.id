import { Head, Link } from '@inertiajs/react';
import {
    CourseOutline,
    type Outline,
} from '@/components/participant/course-outline';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { index, lesson as lessonRoute } from '@/routes/peserta/courses';

export default function ParticipantCourseShow({ course }: { course: Outline }) {
    const lanjut = course.modules
        .flatMap((module) => module.lessons)
        .find((item) => !item.isCompleted && !item.isLocked);

    return (
        <>
            <Head title={course.title} />

            <div className={layout.page}>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>{course.title}</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {course.progressPercent}% selesai
                            {course.requiresSequential &&
                                ' · pelajaran terbuka berurutan'}
                        </p>
                    </div>
                    {lanjut && (
                        <Button asChild>
                            <Link
                                href={lessonRoute([course.slug, lanjut.slug])}
                            >
                                {course.progressPercent === 0
                                    ? 'Mulai Belajar'
                                    : 'Lanjutkan'}
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        className="h-full rounded-full bg-kita-green-500"
                        style={{ width: `${course.progressPercent}%` }}
                    />
                </div>

                <div className={`${surface.card} p-5`}>
                    <CourseOutline outline={course} />
                </div>

                <Link
                    href={index()}
                    className={`${text.muted} hover:underline`}
                >
                    Kembali ke Kelas Saya
                </Link>
            </div>
        </>
    );
}

ParticipantCourseShow.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Kelas Saya', href: '/peserta/kelas' }]}>
        {page}
    </AppLayout>
);
