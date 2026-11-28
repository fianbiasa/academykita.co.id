import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/public/empty-state';
import PublicLayout from '@/layouts/public-layout';

interface Props {
    groups: Record<string, { question: string; answer: string }[]>;
    groupLabels: Record<string, string>;
}

export default function Faq({ groups, groupLabels }: Props) {
    const entries = Object.entries(groups);

    return (
        <>
            <Head title="Pertanyaan yang Sering Diajukan" />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Pertanyaan Umum
                    </h1>
                </div>
            </div>

            <div className="mx-auto max-w-3xl space-y-10 px-4 py-12">
                {entries.length > 0 ? (
                    entries.map(([group, items]) => (
                        <section key={group}>
                            <h2 className="text-sm font-semibold tracking-wide text-kita-green-700 uppercase">
                                {groupLabels[group] ?? group}
                            </h2>
                            <dl className="mt-4 divide-y divide-kita-navy-100 rounded-xl border border-kita-navy-100">
                                {items.map((item, index) => (
                                    <div key={index} className="px-5 py-4">
                                        <dt className="text-sm font-semibold text-kita-navy-900">
                                            {item.question}
                                        </dt>
                                        <dd className="mt-1.5 text-sm text-kita-navy-500">
                                            {item.answer}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    ))
                ) : (
                    <EmptyState
                        title="Belum ada pertanyaan terdaftar"
                        description="Hubungi tim KITA untuk pertanyaan apa pun seputar pelatihan dan sertifikasi."
                    />
                )}
            </div>
        </>
    );
}

Faq.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
