import { Link } from '@inertiajs/react';
import { CheckCircle2, Clock, Layers, Lock, PlayCircle } from 'lucide-react';
import { MediaImage } from '@/components/public/media-image';
import { SectionHeading } from '@/components/public/section-heading';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { formatRupiah } from '@/lib/format';
import { register } from '@/routes';
import { index, preview } from '@/routes/courses';
import { show as schemeShow } from '@/routes/schemes';

interface LessonRow {
    title: string;
    slug: string;
    typeLabel: string;
    durationSeconds: number | null;
    isPreview: boolean;
}

interface CourseData {
    title: string;
    slug: string;
    summary: string | null;
    description: string | null;
    thumbnailPath: string | null;
    level: string;
    accessType: string;
    price: string | null;
    estimatedMinutes: number | null;
    requiresSequential: boolean;
    scheme: { name: string; slug: string } | null;
    modules: { title: string; summary: string | null; lessons: LessonRow[] }[];
}

export default function PublicCourseShow({ course }: { course: CourseData }) {
    const totalLessons = course.modules.reduce(
        (n, module) => n + module.lessons.length,
        0,
    );

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-5xl px-4">
                    <nav
                        aria-label="Breadcrumb"
                        className="text-xs text-kita-navy-300"
                    >
                        <Link href={index()} className="hover:text-white">
                            Kelas Online
                        </Link>
                        <span className="mx-1.5">/</span>
                        <span className="text-white">{course.title}</span>
                    </nav>

                    <h1 className="mt-4 text-3xl font-extrabold tracking-tight text-white md:text-4xl">
                        {course.title}
                    </h1>
                    {course.summary && (
                        <p className="mt-3 max-w-2xl text-kita-navy-200">
                            {course.summary}
                        </p>
                    )}

                    <div className="mt-5 flex flex-wrap gap-4 text-sm text-kita-navy-200">
                        <span className="flex items-center gap-1.5">
                            <Layers className="size-4" aria-hidden />
                            {course.modules.length} modul · {totalLessons}{' '}
                            pelajaran
                        </span>
                        {course.estimatedMinutes !== null && (
                            <span className="flex items-center gap-1.5">
                                <Clock className="size-4" aria-hidden />±
                                {course.estimatedMinutes} menit
                            </span>
                        )}
                        <span>{course.level}</span>
                        <span>
                            {course.accessType}
                            {course.price && ` · ${formatRupiah(course.price)}`}
                        </span>
                    </div>

                    {course.scheme && (
                        <p className="mt-4 text-sm text-kita-navy-300">
                            Menyertai pelatihan{' '}
                            <Link
                                href={schemeShow(course.scheme.slug)}
                                className="text-kita-green-500 hover:underline"
                            >
                                {course.scheme.name}
                            </Link>
                        </p>
                    )}
                </div>
            </div>

            <div className="mx-auto max-w-5xl px-4 py-12">
                <div className="grid gap-10 lg:grid-cols-[1fr_300px]">
                    <div>
                        {course.description && (
                            <div
                                className="prose prose-sm max-w-none"
                                // Disusun staf lewat panel admin.
                                dangerouslySetInnerHTML={{
                                    __html: course.description,
                                }}
                            />
                        )}

                        <div className="mt-10">
                            <SectionHeading
                                title="Isi"
                                accent="Kelas"
                                align="left"
                                subtitle={
                                    course.requiresSequential
                                        ? 'Pelajaran terbuka berurutan setelah Anda terdaftar.'
                                        : undefined
                                }
                            />

                            <div className="mt-6 space-y-6">
                                {course.modules.map((module) => (
                                    <section key={module.title}>
                                        <h3 className="font-bold text-kita-navy-900">
                                            {module.title}
                                        </h3>
                                        {module.summary && (
                                            <p className="mt-1 text-sm text-kita-navy-500">
                                                {module.summary}
                                            </p>
                                        )}

                                        <ul className="mt-3 divide-y rounded-lg border">
                                            {module.lessons.map((item) => (
                                                <li
                                                    key={item.slug}
                                                    className="flex items-center gap-3 px-4 py-2.5 text-sm"
                                                >
                                                    {item.isPreview ? (
                                                        <PlayCircle
                                                            className="size-4 shrink-0 text-kita-green-600"
                                                            aria-hidden
                                                        />
                                                    ) : (
                                                        <Lock
                                                            className="size-3.5 shrink-0 text-kita-navy-300"
                                                            aria-hidden
                                                        />
                                                    )}
                                                    <span className="min-w-0 flex-1">
                                                        {item.isPreview ? (
                                                            <Link
                                                                href={preview([
                                                                    course.slug,
                                                                    item.slug,
                                                                ])}
                                                                className="hover:underline"
                                                            >
                                                                {item.title}
                                                            </Link>
                                                        ) : (
                                                            item.title
                                                        )}
                                                    </span>
                                                    <span className="shrink-0 text-xs text-kita-navy-400">
                                                        {item.isPreview
                                                            ? 'Pratinjau'
                                                            : item.typeLabel}
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    </section>
                                ))}
                            </div>
                        </div>
                    </div>

                    <aside className="h-fit rounded-xl border p-5">
                        <MediaImage
                            path={course.thumbnailPath}
                            alt={course.title}
                            width={480}
                            height={270}
                            className="aspect-video w-full rounded-lg object-cover"
                            fallback="Kelas Online"
                        />

                        <ul className="mt-4 space-y-2 text-sm text-kita-navy-600">
                            <li className="flex items-center gap-2">
                                <CheckCircle2
                                    className="size-4 text-kita-green-600"
                                    aria-hidden
                                />
                                Akses dari perangkat apa pun
                            </li>
                            <li className="flex items-center gap-2">
                                <CheckCircle2
                                    className="size-4 text-kita-green-600"
                                    aria-hidden
                                />
                                Progres belajar tersimpan
                            </li>
                        </ul>

                        <Button asChild className="mt-5 w-full">
                            <Link href={register()}>
                                Daftar untuk Mengikuti
                            </Link>
                        </Button>
                        <p className="mt-2 text-center text-xs text-kita-navy-400">
                            Kelas terbuka otomatis setelah pendaftaran pelatihan
                            Anda diverifikasi.
                        </p>
                    </aside>
                </div>
            </div>
        </>
    );
}

PublicCourseShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
