import { Head, Link } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { Flash } from '@/components/admin/flash';
import AppLayout from '@/layouts/app-layout';
import { edit } from '@/routes/admin/konten';
import { chip, layout, surface, text } from '@/lib/theme';

interface Halaman {
    slug: string;
    judul: string;
    ringkas: string;
    diubah: number;
}

export default function KontenIndex({ halaman }: { halaman: Halaman[] }) {
    return (
        <>
            <Head title="Konten Halaman" />

            <div className={`${layout.page} ${layout.formPage}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>Konten Halaman</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Teks dan gambar di halaman publik, tanpa perlu deploy.
                    </p>
                </div>

                {/*
                    Dua hal yang menentukan cara staf memakai halaman ini,
                    dan keduanya tidak terbaca dari formulirnya sendiri.
                */}
                <div className="rounded-xl border border-ds-blue-200 bg-ds-blue-50 px-4 py-3 text-[13px] text-ds-ink-soft">
                    Kolom yang dibiarkan kosong memakai teks bawaan — jadi isi
                    yang perlu saja. Versi Inggris juga boleh kosong; yang
                    kosong memakai teks Inggris bawaan, bukan teks Indonesia.
                </div>

                <div className="grid gap-3">
                    {halaman.map((satu) => (
                        <Link
                            key={satu.slug}
                            href={edit(satu.slug)}
                            className={`${surface.interactive} flex items-start gap-4 p-5`}
                        >
                            <span
                                className={`grid size-10 shrink-0 place-items-center rounded-xl ${chip.blue}`}
                            >
                                <FileText className="size-5" aria-hidden />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="font-semibold text-ds-ink">
                                    {satu.judul}
                                </p>
                                <p className={`mt-0.5 ${text.muted}`}>
                                    {satu.ringkas}
                                </p>
                            </div>
                            <span className="shrink-0 text-[11px] text-ds-ink-faint">
                                {satu.diubah === 0
                                    ? 'Semua bawaan'
                                    : `${satu.diubah} kolom disesuaikan`}
                            </span>
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}

KontenIndex.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/admin' }]}>
        {page}
    </AppLayout>
);
