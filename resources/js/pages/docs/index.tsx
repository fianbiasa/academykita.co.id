import { Head, Link } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { show } from '@/routes/docs';

interface Item {
    slug: string;
    title: string;
    summary: string;
}

interface Group {
    label: string;
    items: Item[];
}

export default function PanduanIndex({ groups }: { groups: Group[] }) {
    return (
        <>
            <Head title="Panduan Area Kerja" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Panduan Area Kerja</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Satu halaman untuk setiap menu: apa fungsinya, langkah
                        kerjanya, dan kekeliruan yang paling sering terjadi.
                    </p>
                </div>

                {groups.map((group) => (
                    <section key={group.label}>
                        <h2 className={text.sectionTitle}>{group.label}</h2>

                        <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {group.items.map((item) => (
                                <Link
                                    key={item.slug}
                                    href={show(item.slug)}
                                    className={`${surface.card} flex gap-3 p-4 transition-colors hover:border-kita-navy-400`}
                                >
                                    <BookOpen
                                        className="mt-0.5 size-4 shrink-0 text-kita-green-600"
                                        aria-hidden
                                    />
                                    <span className="min-w-0">
                                        <span className="block text-sm font-bold text-kita-navy-900">
                                            {item.title}
                                        </span>
                                        <span
                                            className={`mt-0.5 block ${text.muted}`}
                                        >
                                            {item.summary}
                                        </span>
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </section>
                ))}
            </div>
        </>
    );
}

PanduanIndex.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
