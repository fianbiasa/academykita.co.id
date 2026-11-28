import { Head, usePage } from '@inertiajs/react';
import { Section } from '@/components/public/section';
import PublicLayout from '@/layouts/public-layout';
import type { CompanyInfo } from '@/types/public';

interface Props {
    personnel: { name: string; jobTitle: string }[];
    partners: { name: string; type: string; description: string | null }[];
    coreValues: { letter: string; title: string; description: string }[];
}

export default function About({ personnel, coreValues }: Props) {
    const { company } = usePage<{ company: CompanyInfo }>().props;

    const legality = [
        ['Nama kelembagaan', company.name],
        ['Badan hukum', company.legalName],
        ['Status operasional', company.operationalStatus],
        ['Pengesahan SK AHU', company.ahuNumber],
        ['Nomor Induk Berusaha (NIB)', company.nib],
        ['NPWP perusahaan', company.npwp],
        ['Alamat sarana uji & kantor', company.address],
    ];

    return (
        <>
            <Head title="Tentang Kami" />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Tentang KITA
                    </h1>
                    <p className="mt-4 max-w-3xl text-sm leading-relaxed text-kita-navy-100">
                        {company.name} adalah lembaga pelatihan profesional yang
                        berdedikasi untuk mencetak talenta-talenta unggul di
                        Indonesia. Kami hadir sebagai solusi atas kesenjangan
                        antara dunia pendidikan dan kebutuhan industri nyata.
                        Dengan kurikulum yang adaptif dan berbasis praktik, KITA
                        membantu individu serta organisasi mencapai standar
                        kompetensi tertinggi di bidangnya.
                    </p>
                </div>
            </div>

            <Section title="Nilai-Nilai Utama" subtitle="Core Values">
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
                title="Data Profil & Legalitas"
                subtitle="Profile & Legality"
                description="Seluruh kegiatan pelatihan dan uji kompetensi KITA diselenggarakan di bawah badan hukum yang terdaftar resmi."
            >
                <dl className="divide-y divide-kita-navy-100 overflow-hidden rounded-xl border border-kita-navy-100">
                    {legality.map(([label, value]) => (
                        <div
                            key={label}
                            className="grid gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4"
                        >
                            <dt className="text-sm font-medium text-kita-navy-500">
                                {label}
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
                    title="Personil"
                    subtitle="Personnel"
                    description="Struktur manajemen dan verifikator yang bertanggung jawab atas kelancaran operasional pelatihan serta pelaksanaan uji kompetensi."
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
