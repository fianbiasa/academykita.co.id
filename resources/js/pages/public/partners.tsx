import { Head } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import { Section } from '@/components/public/section';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';

interface Partner {
    name: string;
    type: string;
    logoPath: string | null;
    website: string | null;
    description: string | null;
    mouScope: string | null;
    mouSignedAt: string | null;
}

const TYPE_LABELS: Record<string, string> = {
    lsp: 'Lembaga Sertifikasi Profesi',
    lpk: 'Lembaga Pelatihan Kerja',
    corporate: 'Mitra Korporat',
    instansi: 'Instansi',
};

export default function Partners({
    partners,
    cooperationScopes,
}: {
    partners: Partner[];
    cooperationScopes: string[];
}) {
    return (
        <>
            <Head title="Mitra & Kerja Sama" />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Mitra & Kerja Sama
                    </h1>
                    <p className="mt-2 max-w-3xl text-sm text-kita-navy-100">
                        KITA membangun sinergi dan kemitraan resmi melalui Nota
                        Kesepahaman (MoU) bersama lembaga sertifikasi dan
                        pelatihan terpercaya.
                    </p>
                </div>
            </div>

            <Section
                title="Ruang Lingkup Kerja Sama"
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

            <Section title="Mitra Kami" subtitle="Our Partners">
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
                                        alt={`Logo ${partner.name}`}
                                        width={240}
                                        height={120}
                                        className="mb-4 h-12 w-auto object-contain"
                                    />
                                )}

                                <span className="text-xs font-medium text-kita-navy-600">
                                    {TYPE_LABELS[partner.type] ?? partner.type}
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
                                        MoU sejak{' '}
                                        {formatDate(partner.mouSignedAt)}
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title="Daftar mitra sedang disiapkan"
                        description="Informasi mitra LSP dan LPK akan segera ditampilkan di halaman ini."
                    />
                )}
            </Section>
        </>
    );
}

Partners.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
