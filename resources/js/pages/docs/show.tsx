import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { index, show } from '@/routes/docs';

interface Item {
    slug: string;
    title: string;
    summary: string;
}

interface Group {
    label: string;
    items: Item[];
}

interface Props {
    page: { slug: string; title: string; summary: string; group: string };
    html: string;
    groups: Group[];
}

export default function PanduanShow({ page, html, groups }: Props) {
    return (
        <>
            <Head title={`${page.title} — Panduan`} />

            <div className={layout.page}>
                <Link
                    href={index()}
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Semua panduan
                </Link>

                <div className="grid gap-6 lg:grid-cols-[1fr_16rem]">
                    <article className={`${surface.card} p-6`}>
                        <p className={text.mono}>{page.group}</p>
                        <h1 className={`mt-1 ${text.pageTitle}`}>
                            {page.title}
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>{page.summary}</p>

                        {/*
                            Sudah dibersihkan di server dengan daftar tag
                            yang sempit — tanpa style, class, maupun id.
                        */}
                        <div
                            className="prose mt-6"
                            dangerouslySetInnerHTML={{ __html: html }}
                        />
                    </article>

                    <nav aria-label="Daftar panduan" className="space-y-5">
                        {groups.map((group) => (
                            <div key={group.label}>
                                <p className="text-xs font-bold tracking-wide text-kita-navy-500 uppercase">
                                    {group.label}
                                </p>
                                <ul className="mt-2 space-y-1">
                                    {group.items.map((item) => (
                                        <li key={item.slug}>
                                            <Link
                                                href={show(item.slug)}
                                                aria-current={
                                                    item.slug === page.slug
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={`block rounded px-2 py-1 text-sm ${
                                                    item.slug === page.slug
                                                        ? 'bg-kita-green-50 font-semibold text-kita-navy-900'
                                                        : 'text-kita-navy-600 hover:bg-kita-navy-50'
                                                }`}
                                            >
                                                {item.title}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </nav>
                </div>
            </div>
        </>
    );
}

PanduanShow.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
