import { Link } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';
import { home } from '@/routes';

export interface CompanyInfo {
    name: string;
    legalName: string;
    operationalStatus: string;
    address: string;
    email: string;
    instagram: string;
    ahuNumber: string;
    nib: string;
    npwp: string;
    phones: { name: string; phone: string }[];
}

interface PublicLayoutProps extends PropsWithChildren {
    company: CompanyInfo;
}

const NAV_ITEMS = [
    { label: 'Tentang Kami', href: '/tentang-kami' },
    { label: 'Pelatihan', href: '/pelatihan' },
    { label: 'Jadwal', href: '/jadwal' },
    { label: 'Kelas Online', href: '/kelas-online' },
    { label: 'Blog', href: '/blog' },
    { label: 'Kontak', href: '/kontak' },
];

export default function PublicLayout({ children, company }: PublicLayoutProps) {
    return (
        <div className="flex min-h-screen flex-col bg-white text-kita-navy-900">
            <header className="sticky top-0 z-50 bg-kita-navy-950/95 backdrop-blur">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-4">
                    <Link href={home()} className="text-lg font-bold text-white">
                        {company.name}
                    </Link>

                    <nav className="hidden items-center gap-6 md:flex">
                        {NAV_ITEMS.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className="text-sm text-kita-navy-100 transition-colors hover:text-kita-lime-500"
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>

                    <Link
                        href="/pelatihan-perusahaan"
                        className="rounded-md bg-kita-lime-500 px-4 py-2 text-sm font-semibold text-kita-navy-950 transition-colors hover:bg-kita-lime-600"
                    >
                        Pelatihan Perusahaan
                    </Link>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="bg-kita-navy-950 text-kita-navy-100">
                <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-4">
                    <div className="md:col-span-2">
                        <p className="text-base font-bold text-white">{company.legalName}</p>
                        <p className="mt-2 text-sm text-kita-sky-300">{company.operationalStatus}</p>
                        <p className="mt-4 max-w-md text-sm leading-relaxed">{company.address}</p>
                    </div>

                    <div>
                        <p className="text-sm font-semibold text-kita-lime-500">Kontak</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li>
                                <a href={`mailto:${company.email}`} className="hover:text-kita-lime-500">
                                    {company.email}
                                </a>
                            </li>
                            {company.phones.map((contact) => (
                                <li key={contact.phone}>
                                    <a
                                        href={`https://wa.me/${contact.phone.replace(/\D/g, '')}`}
                                        className="hover:text-kita-lime-500"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        {contact.name} — {contact.phone}
                                    </a>
                                </li>
                            ))}
                            <li>
                                <a
                                    href={`https://instagram.com/${company.instagram}`}
                                    className="hover:text-kita-lime-500"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    @{company.instagram}
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p className="text-sm font-semibold text-kita-lime-500">Legalitas</p>
                        <dl className="mt-3 space-y-2 text-sm">
                            <div>
                                <dt className="text-kita-navy-300">SK AHU</dt>
                                <dd>{company.ahuNumber}</dd>
                            </div>
                            <div>
                                <dt className="text-kita-navy-300">NIB</dt>
                                <dd>{company.nib}</dd>
                            </div>
                            <div>
                                <dt className="text-kita-navy-300">NPWP</dt>
                                <dd>{company.npwp}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div className="border-t border-white/10">
                    <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-kita-navy-300 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            &copy; {new Date().getFullYear()} {company.legalName}. Hak cipta dilindungi.
                        </p>
                        <p>
                            Dikembangkan oleh{' '}
                            <a
                                href="https://jowtech.my.id"
                                className="font-medium text-kita-sky-300 hover:text-kita-lime-500"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                Jowtech
                            </a>
                        </p>
                    </div>
                </div>
            </footer>
        </div>
    );
}
