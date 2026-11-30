import { usePage } from '@inertiajs/react';
import { Section } from '@/components/public/section';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
import type { CompanyInfo } from '@/types/public';

interface Props {
    personnel: { name: string; jobTitle: string }[];
    partners: { name: string; type: string; description: string | null }[];
    coreValues: { letter: string; title: string; description: string }[];
}

export default function About({ personnel, coreValues }: Props) {
    const { company } = usePage<{ company: CompanyInfo }>().props;
    const { t } = useTranslation();

    const legality = [
        ['name', company.name],
        ['legal_name', company.legalName],
        ['operational_status', company.operationalStatus],
        ['ahu', company.ahuNumber],
        ['nib', company.nib],
        ['npwp', company.npwp],
        ['address', company.address],
    ];

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('about.heading')}
                    </h1>
                    <p className="mt-4 max-w-3xl text-sm leading-relaxed text-kita-navy-100">
                        {t('about.lead', { company: company.name })}
                    </p>
                </div>
            </div>

            <Section title={t('about.values_title')} subtitle="Core Values">
                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {coreValues.map((value) => (
                        <div
                            key={value.letter}
                            className="rounded-xl border border-kita-navy-100 p-6 text-center"
                        >
                            <p className="text-4xl font-bold text-kita-green-600">
                                {value.letter}
                            </p>
                            <p className="mt-2 text-sm font-semibold tracking-wide text-kita-navy-700 uppercase">
                                {value.title}
                            </p>
                            <p className="mt-2 text-xs text-kita-navy-500">
                                {value.description}
                            </p>
                        </div>
                    ))}
                </div>
            </Section>

            <Section
                title={t('about.legality_title')}
                subtitle="Profile & Legality"
                description={t('about.legality_description')}
            >
                <dl className="divide-y divide-kita-navy-100 overflow-hidden rounded-xl border border-kita-navy-100">
                    {legality.map(([key, value]) => (
                        <div
                            key={key}
                            className="grid gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4"
                        >
                            <dt className="text-sm font-medium text-kita-navy-500">
                                {t(`about.legality.${key}`)}
                            </dt>
                            <dd className="text-sm text-kita-navy-900 sm:col-span-2">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
            </Section>

            {personnel.length > 0 && (
                <Section
                    title={t('about.personnel_title')}
                    subtitle="Personnel"
                    description={t('about.personnel_description')}
                    tone="dark"
                >
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {personnel.map((person) => (
                            <div
                                key={person.name}
                                className="rounded-xl border border-white/10 bg-white/5 p-5"
                            >
                                <p className="text-xs font-medium text-kita-green-500">
                                    {person.jobTitle}
                                </p>
                                <p className="mt-1.5 text-base font-semibold text-white">
                                    {person.name}
                                </p>
                            </div>
                        ))}
                    </div>
                </Section>
            )}
        </>
    );
}

About.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
