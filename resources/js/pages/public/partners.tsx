import { Check } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import { Section } from '@/components/public/section';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';

interface Partner {
    name: string;
    type: string;
    logoPath: string | null;
    website: string | null;
    description: string | null;
    mouScope: string | null;
    mouSignedAt: string | null;
}

export default function Partners({
    partners,
    cooperationScopes,
}: {
    partners: Partner[];
    cooperationScopes: string[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('partners.heading')}
                    </h1>
                    <p className="mt-2 max-w-3xl text-sm text-kita-navy-100">
                        {t('partners.lead')}
                    </p>
                </div>
            </div>

            <Section
                title={t('partners.scope_title')}
                subtitle="Cooperation Scope"
            >
                <ul className="grid gap-3 sm:grid-cols-2">
                    {cooperationScopes.map((scope) => (
                        <li
                            key={scope}
                            className="flex gap-3 rounded-xl border border-kita-navy-100 p-4 text-sm text-kita-navy-700"
                        >
                            <Check
                                className="mt-0.5 size-4 shrink-0 text-kita-green-700"
                                aria-hidden
                            />
                            <span>{scope}</span>
                        </li>
                    ))}
                </ul>
            </Section>

            <Section title={t('partners.list_title')} subtitle="Our Partners">
                {partners.length > 0 ? (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {partners.map((partner) => (
                            <div
                                key={partner.name}
                                className="rounded-xl border border-kita-navy-100 bg-white p-6"
                            >
                                {partner.logoPath && (
                                    <MediaImage
                                        path={partner.logoPath}
                                        alt={t('partners.logo_alt', {
                                            name: partner.name,
                                        })}
                                        width={240}
                                        height={120}
                                        className="mb-4 h-12 w-auto object-contain"
                                    />
                                )}

                                <span className="text-xs font-medium text-kita-navy-600">
                                    {t(`partners.types.${partner.type}`)}
                                </span>
                                <h3 className="mt-1.5 text-base font-semibold text-kita-navy-900">
                                    {partner.name}
                                </h3>
                                {partner.description && (
                                    <p className="mt-2 text-sm text-kita-navy-500">
                                        {partner.description}
                                    </p>
                                )}
                                {partner.mouSignedAt && (
                                    <p className="mt-3 text-xs text-kita-navy-500">
                                        {t('partners.mou_since', {
                                            date: formatDate(
                                                partner.mouSignedAt,
                                            ),
                                        })}
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title={t('partners.empty_title')}
                        description={t('partners.empty_description')}
                    />
                )}
            </Section>
        </>
    );
}

Partners.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
