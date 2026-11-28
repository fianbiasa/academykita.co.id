import { Link, usePage } from '@inertiajs/react';
import { Menu, MessageCircle, X } from 'lucide-react';
import { type PropsWithChildren, useState } from 'react';
import { about, faq, home } from '@/routes';
import { index as batchIndex } from '@/routes/batches';
import { index as blogIndex } from '@/routes/blog';
import { index as contactIndex } from '@/routes/contact';
import { index as corporateIndex } from '@/routes/corporate';
import { index as mentorsIndex } from '@/routes/mentors';
import { index as partnersIndex } from '@/routes/partners';
import { index as schemesIndex } from '@/routes/schemes';
import type { CompanyInfo } from '@/types/public';

const NAV_ITEMS = [
    { label: 'Tentang Kami', href: () => about() },
    { label: 'Pelatihan', href: () => schemesIndex() },
    { label: 'Jadwal', href: () => batchIndex() },
    { label: 'Pengajar', href: () => mentorsIndex() },
    { label: 'Mitra', href: () => partnersIndex() },
    { label: 'Blog', href: () => blogIndex() },
    { label: 'FAQ', href: () => faq() },
    { label: 'Kontak', href: () => contactIndex() },
];

export default function PublicLayout({ children }: PropsWithChildren) {
    const { company } = usePage<{ company: CompanyInfo }>().props;
    const [menuOpen, setMenuOpen] = useState(false);

    const whatsappNumber = (company?.whatsapp ?? '').replace(/\D/g, '');

    return (
        <div className="flex min-h-screen flex-col bg-white text-kita-navy-900">
            <header className="sticky top-0 z-50 bg-kita-navy-950/95 backdrop-blur">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                    <Link href={home()} className="shrink-0 text-base font-bold text-white">
                        {company?.shortName ?? 'KITA'}
                        <span className="ml-2 hidden text-xs font-normal text-kita-navy-300 sm:inline">
                            {company?.name}
                        </span>
                    </Link>

                    <nav className="hidden items-center gap-5 lg:flex">
                        {NAV_ITEMS.map((item) => (
                            <Link
                                key={item.label}
                                href={item.href()}
                                prefetch
                                className="text-sm text-kita-navy-100 transition-colors hover:text-kita-gold-500"
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        <Link
                            href={corporateIndex()}
                            className="hidden rounded-md bg-kita-gold-500 px-4 py-2 text-sm font-semibold text-kita-navy-950 transition-colors hover:bg-kita-gold-600 sm:block"
                        >
                            Pelatihan Perusahaan
                        </Link>

                        <button
                            type="button"
                            onClick={() => setMenuOpen((open) => !open)}
                            className="rounded-md p-2 text-white lg:hidden"
                            aria-label={menuOpen ? 'Tutup menu' : 'Buka menu'}
                            aria-expanded={menuOpen}
                        >
                            {menuOpen ? <X className="size-5" /> : <Menu className="size-5" />}
                        </button>
                    </div>
                </div>

                {menuOpen && (
                    <nav className="border-t border-white/10 lg:hidden">
                        <div className="mx-auto flex max-w-6xl flex-col px-4 py-2">
                            {NAV_ITEMS.map((item) => (
                                <Link
                                    key={item.label}
                                    href={item.href()}
                                    onClick={() => setMenuOpen(false)}
                                    className="py-2.5 text-sm text-kita-navy-100 hover:text-kita-gold-500"
                                >
                                    {item.label}
                                </Link>
                            ))}
                            <Link
                                href={corporateIndex()}
                                onClick={() => setMenuOpen(false)}
                                className="py-2.5 text-sm font-semibold text-kita-gold-500"
                            >
                                Pelatihan Perusahaan
                            </Link>
                        </div>
                    </nav>
                )}
            </header>

            <main className="flex-1">{children}</main>

            <footer className="bg-kita-navy-950 text-kita-navy-100">
                <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-4">
                    <div className="md:col-span-2">
                        <p className="text-base font-bold text-white">{company?.legalName}</p>
                        <p className="mt-2 text-sm text-kita-sky-300">
                            {company?.operationalStatus}
                        </p>
                        <p className="mt-4 max-w-md text-sm leading-relaxed">{company?.address}</p>
                    </div>

                    <div>
                        <p className="text-sm font-semibold text-kita-gold-500">Kontak</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li>
                                <a
                                    href={`mailto:${company?.email}`}
                                    className="hover:text-kita-gold-500"
                                >
                                    {company?.email}
                                </a>
                            </li>
                            {(company?.phones ?? []).map((item) => (
                                <li key={item.phone}>
                                    <a
                                        href={`https://wa.me/${item.phone.replace(/\D/g, '')}`}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="hover:text-kita-gold-500"
                                    >
                                        {item.name} — {item.phone}
                                    </a>
                                </li>
                            ))}
                            <li>
                                <a
                                    href={`https://instagram.com/${company?.instagram}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="hover:text-kita-gold-500"
                                >
                                    @{company?.instagram}
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p className="text-sm font-semibold text-kita-gold-500">Legalitas</p>
                        <dl className="mt-3 space-y-2 text-sm">
                            <div>
                                <dt className="text-kita-navy-300">SK AHU</dt>
                                <dd>{company?.ahuNumber}</dd>
                            </div>
                            <div>
                                <dt className="text-kita-navy-300">NIB</dt>
                                <dd>{company?.nib}</dd>
                            </div>
                            <div>
                                <dt className="text-kita-navy-300">NPWP</dt>
                                <dd>{company?.npwp}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div className="border-t border-white/10">
                    <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-kita-navy-300 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            &copy; {new Date().getFullYear()} {company?.legalName}. Hak cipta
                            dilindungi.
                        </p>
                        <p>
                            Dikembangkan oleh{' '}
                            <a
                                href="https://jowtech.my.id"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-medium text-kita-sky-300 hover:text-kita-gold-500"
                            >
                                Jowtech
                            </a>
                        </p>
                    </div>
                </div>
            </footer>

            {whatsappNumber && (
                <a
                    href={`https://wa.me/${whatsappNumber}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="fixed right-5 bottom-5 z-50 flex size-14 items-center justify-center rounded-full bg-kita-gold-500 text-kita-navy-950 shadow-lg transition-transform hover:scale-105"
                    aria-label="Hubungi kami lewat WhatsApp"
                >
                    <MessageCircle className="size-6" />
                </a>
            )}
        </div>
    );
}
