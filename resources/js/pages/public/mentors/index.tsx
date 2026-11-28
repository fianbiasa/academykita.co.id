import { Head, Link } from '@inertiajs/react';
import { BadgeCheck } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import PublicLayout from '@/layouts/public-layout';
import { show } from '@/routes/mentors';

interface Mentor {
    id: number;
    name: string;
    academicTitle: string | null;
    headline: string | null;
    expertise: string[];
    isAssessor: boolean;
}

export default function MentorIndex({ mentors }: { mentors: Mentor[] }) {
    return (
        <>
            <Head title="Pengajar & Asesor" />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Pengajar & Asesor
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        Pelatihan diajar langsung oleh praktisi yang sudah
                        bertahun-tahun bekerja di bidangnya, termasuk asesor
                        kompetensi berlisensi.
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-6xl px-4 py-12">
                {mentors.length > 0 ? (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {mentors.map((mentor) => (
                            <div
                                key={mentor.id}
                                className="rounded-xl border border-kita-navy-100 bg-white p-6"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <h2 className="text-base font-semibold text-kita-navy-900">
                                        <Link
                                            href={show(mentor.id)}
                                            className="hover:text-kita-navy-700"
                                        >
                                            {mentor.name}
                                            {mentor.academicTitle &&
                                                `, ${mentor.academicTitle}`}
                                        </Link>
                                    </h2>
                                    {mentor.isAssessor && (
                                        <span
                                            title="Asesor kompetensi berlisensi"
                                            className="flex shrink-0 items-center gap-1 rounded-full bg-kita-green-100 px-2 py-0.5 text-xs font-medium text-kita-green-700"
                                        >
                                            <BadgeCheck
                                                className="size-3"
                                                aria-hidden
                                            />
                                            Asesor
                                        </span>
                                    )}
                                </div>

                                {mentor.headline && (
                                    <p className="mt-1.5 text-sm text-kita-navy-500">
                                        {mentor.headline}
                                    </p>
                                )}

                                {mentor.expertise.length > 0 && (
                                    <ul className="mt-4 flex flex-wrap gap-1.5">
                                        {mentor.expertise.map((item) => (
                                            <li
                                                key={item}
                                                className="rounded-full bg-kita-navy-50 px-2.5 py-1 text-xs text-kita-navy-500"
                                            >
                                                {item}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title="Profil pengajar sedang disiapkan"
                        description="Daftar pengajar dan asesor akan segera ditampilkan di halaman ini."
                    />
                )}
            </div>
        </>
    );
}

MentorIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
