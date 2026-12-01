import { Link } from '@inertiajs/react';
import { BadgeCheck } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
import { mediaUrl } from '@/lib/media';
import { show } from '@/routes/mentors';

interface Mentor {
    id: number;
    name: string;
    avatarPath: string | null;
    academicTitle: string | null;
    headline: string | null;
    expertise: string[];
    isAssessor: boolean;
}

export default function MentorIndex({ mentors }: { mentors: Mentor[] }) {
    const { t } = useTranslation();

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('mentors.heading')}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        {t('mentors.lead')}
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
                                {mentor.avatarPath !== null && (
                                    <Link
                                        href={show(mentor.id)}
                                        className="mb-4 block"
                                    >
                                        <img
                                            src={
                                                mediaUrl(mentor.avatarPath) ??
                                                ''
                                            }
                                            alt={mentor.name}
                                            width={80}
                                            height={80}
                                            loading="lazy"
                                            className="size-20 rounded-full object-cover"
                                        />
                                    </Link>
                                )}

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
                                            title={t('mentors.assessor_title')}
                                            className="flex shrink-0 items-center gap-1 rounded-full bg-kita-green-100 px-2 py-0.5 text-xs font-medium text-kita-green-700"
                                        >
                                            <BadgeCheck
                                                className="size-3"
                                                aria-hidden
                                            />
                                            {t('mentors.assessor')}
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
                        title={t('mentors.empty_title')}
                        description={t('mentors.empty_description')}
                    />
                )}
            </div>
        </>
    );
}

MentorIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
