import { Link, router } from '@inertiajs/react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import { Pagination } from '@/components/public/pagination';
import { SectionHeading } from '@/components/public/section-heading';
import { Input } from '@/components/ui/input';
import PublicLayout from '@/layouts/public-layout';
import { formatRupiah } from '@/lib/format';
import { index, show } from '@/routes/courses';
import type { Paginated } from '@/types/public';

interface Row {
    title: string;
    slug: string;
    summary: string | null;
    thumbnailPath: string | null;
    level: string;
    accessType: string;
    price: string | null;
    estimatedMinutes: number | null;
    modulesCount: number;
    schemeName: string | null;
}

export default function PublicCourseIndex({
    courses,
    filters,
}: {
    courses: Paginated<Row>;
    filters: { cari: string };
}) {
    return (
        <div className="mx-auto max-w-6xl px-4 py-12">
            <SectionHeading
                title="Kelas"
                accent="Online"
                subtitle="Materi K3 yang dapat dipelajari kapan saja. Pelajaran bertanda pratinjau bisa dicoba tanpa mendaftar."
                align="left"
            />

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    const value = new FormData(event.currentTarget).get('cari');
                    router.get(
                        index().url,
                        { cari: value || undefined },
                        { preserveState: true },
                    );
                }}
                className="mt-8 max-w-sm"
            >
                <Input
                    name="cari"
                    defaultValue={filters.cari}
                    placeholder="Cari kelas"
                />
            </form>

            {courses.data.length === 0 ? (
                <div className="mt-8">
                    <EmptyState
                        title="Belum ada kelas online"
                        description="Kelas online KITA sedang disiapkan. Sementara itu, lihat katalog pelatihan tatap muka kami."
                    />
                </div>
            ) : (
                <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {courses.data.map((course) => (
                        <Link
                            key={course.slug}
                            href={show(course.slug)}
                            className="group overflow-hidden rounded-xl border border-kita-navy-100 bg-white transition hover:border-kita-green-500"
                        >
                            <MediaImage
                                path={course.thumbnailPath}
                                alt={course.title}
                                width={480}
                                height={270}
                                className="aspect-video w-full object-cover"
                                fallback="Kelas Online"
                            />

                            <div className="p-4">
                                <p className="text-[11px] font-semibold tracking-wide text-kita-green-700 uppercase">
                                    {course.level} · {course.accessType}
                                </p>
                                <h3 className="mt-1.5 font-bold text-kita-navy-900 group-hover:text-kita-green-700">
                                    {course.title}
                                </h3>
                                {course.summary && (
                                    <p className="mt-1.5 line-clamp-2 text-sm text-kita-navy-500">
                                        {course.summary}
                                    </p>
                                )}
                                <p className="mt-3 text-xs text-kita-navy-500">
                                    {course.modulesCount} modul
                                    {course.estimatedMinutes !== null &&
                                        ` · ±${course.estimatedMinutes} menit`}
                                    {course.price &&
                                        ` · ${formatRupiah(course.price)}`}
                                </p>
                            </div>
                        </Link>
                    ))}
                </div>
            )}

            <div className="mt-8">
                <Pagination meta={courses} />
            </div>
        </div>
    );
}

PublicCourseIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
