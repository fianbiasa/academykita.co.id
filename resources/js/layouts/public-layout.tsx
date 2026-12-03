import { Link, usePage } from '@inertiajs/react';
import {
    Facebook,
    Instagram,
    Linkedin,
    Mail,
    Menu,
    MessageCircle,
    Phone,
    Search,
    Send,
    X,
} from 'lucide-react';
import { type PropsWithChildren, useState } from 'react';
import { about, dashboard, faq, home, search } from '@/routes';
import { form as verifyForm } from '@/routes/certificates/verify';
import { index as eventsIndex } from '@/routes/events';
import { index as galleryIndex } from '@/routes/gallery';
import { index as batchIndex } from '@/routes/batches';
import { index as blogIndex } from '@/routes/blog';
import { index as coursesIndex } from '@/routes/courses';
import { index as contactIndex } from '@/routes/contact';
import { index as corporateIndex } from '@/routes/corporate';
import { index as mentorsIndex } from '@/routes/mentors';
import { index as partnersIndex } from '@/routes/partners';
import { index as schemesIndex } from '@/routes/schemes';
import { login, register } from '@/routes';
import type { Auth } from '@/types/auth';
import { LanguageSwitcher } from '@/components/public/language-switcher';
import { Seo } from '@/components/public/seo';
import { useTranslation } from '@/lib/i18n';
import type { CompanyInfo } from '@/types/public';

/*
 * Label menu disimpan sebagai kunci kamus, bukan sebagai teks. Daftarnya
 * dibuat di luar komponen agar tidak dirakit ulang setiap render, dan
 * kunci — berbeda dari teks Indonesia — tetap stabil saat bahasanya
 * berganti sehingga aman dipakai sebagai `key` React.
 */
const NAV_ITEMS = [
    { key: 'nav.home', href: () => home() },
    { key: 'nav.schemes', href: () => schemesIndex() },
    { key: 'nav.batches', href: () => batchIndex() },
    { key: 'nav.courses', href: () => coursesIndex() },
    { key: 'nav.mentors', href: () => mentorsIndex() },
    { key: 'nav.partners', href: () => partnersIndex() },
    { key: 'nav.blog', href: () => blogIndex() },
    { key: 'nav.gallery', href: () => galleryIndex() },
    { key: 'nav.about', href: () => about() },
    { key: 'nav.contact', href: () => contactIndex() },
];

const FOOTER_LINKS = [
    {
        key: 'footer.quick_links',
        items: [
            { key: 'nav.home', href: () => home() },
            { key: 'nav.schemes', href: () => schemesIndex() },
            { key: 'nav.batches', href: () => batchIndex() },
            { key: 'footer.about_us', href: () => about() },
            { key: 'nav.contact', href: () => contactIndex() },
        ],
    },
    {
        key: 'footer.information',
        items: [
            { key: 'footer.events', href: () => eventsIndex() },
            { key: 'nav.corporate', href: () => corporateIndex() },
            { key: 'footer.mentors', href: () => mentorsIndex() },
            { key: 'footer.partners', href: () => partnersIndex() },
            { key: 'footer.gallery', href: () => galleryIndex() },
            { key: 'nav.blog', href: () => blogIndex() },
            { key: 'footer.verify', href: () => verifyForm() },
            { key: 'footer.faq', href: () => faq() },
        ],
    },
];

export default function PublicLayout({ children }: PropsWithChildren) {
    const { company, auth } = usePage<{ company: CompanyInfo; auth: Auth }>()
        .props;
    const { t } = useTranslation();
    const [menuOpen, setMenuOpen] = useState(false);

    const whatsapp = (company?.whatsapp ?? '').replace(/\D/g, '');

    return (
        <div className="flex min-h-screen flex-col bg-white text-kita-navy-900">
            {/* Judul, deskripsi, dan JSON-LD datang dari prop `seo` milik
                controller — satu tempat, bukan ditempel di tiap halaman. */}
            <Seo />

            {/* Bilah informasi tipis */}
            <div className="hidden bg-kita-navy-900 text-white md:block">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2 text-xs">
                    <div className="flex items-center gap-5">
                        <a
                            href={`mailto:${company?.email}`}
                            className="flex items-center gap-1.5 hover:text-kita-green-500"
                        >
                            <Mail className="size-3.5" aria-hidden />
                            {company?.email}
                        </a>
                        {company?.phones?.[0] && (
                            <a
                                href={`https://wa.me/${company.phones[0].phone.replace(/\D/g, '')}`}
                                className="flex items-center gap-1.5 hover:text-kita-green-500"
                            >
                                <Phone className="size-3.5" aria-hidden />
                                {company.phones[0].phone}
                            </a>
                        )}
                    </div>

                    <div className="flex items-center gap-3">
                        <span className="text-kita-navy-200">
                            {t('nav.follow_us')}
                        </span>
                        <a
                            href={`https://instagram.com/${company?.instagram}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Instagram KITA"
                            className="hover:text-kita-green-500"
                        >
                            <Instagram className="size-4" />
                        </a>
                        <a
                            href={`https://wa.me/${whatsapp}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="WhatsApp KITA"
                            className="hover:text-kita-green-500"
                        >
                            <MessageCircle className="size-4" />
                        </a>
                        {/*
                            Ikon hanya tampil bila akunnya diisi di
                            Pengaturan. Sebelumnya keduanya <span> mati
                            berwarna abu — pengunjung mengkliknya dan
                            tidak terjadi apa pun, yang terbaca sebagai
                            situs rusak, bukan sebagai akun yang memang
                            belum ada.
                        */}
                        {company?.facebook && (
                            <a
                                href={`https://facebook.com/${company.facebook}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Facebook KITA"
                                className="hover:text-kita-green-500"
                            >
                                <Facebook className="size-4" />
                            </a>
                        )}
                        {company?.linkedin && (
                            <a
                                href={`https://linkedin.com/company/${company.linkedin}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="LinkedIn KITA"
                                className="hover:text-kita-green-500"
                            >
                                <Linkedin className="size-4" />
                            </a>
                        )}

                        <LanguageSwitcher className="ml-2 border-l border-white/15 pl-3" />
                    </div>
                </div>
            </div>

            {/* Header utama */}
            <header className="sticky top-0 z-50 border-b border-kita-navy-100 bg-white">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
                    <Link href={home()} className="shrink-0">
                        {/* Logo resmi sudah memuat nama lembaga, jadi tidak
                            diulang sebagai teks terpisah di sebelahnya. */}
                        <img
                            src="/images/logo-kita.png"
                            alt={
                                company?.legalName ??
                                'Kompetensi Indonesia Training Academy'
                            }
                            width={640}
                            height={144}
                            className="h-9 w-auto md:h-10"
                        />
                    </Link>

                    <nav className="hidden items-center gap-4 lg:flex xl:gap-5">
                        {NAV_ITEMS.map((item) => (
                            <Link
                                key={item.key}
                                href={item.href()}
                                prefetch
                                className="text-sm font-medium text-kita-navy-700 transition-colors hover:text-kita-green-600"
                            >
                                {t(item.key)}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        <Link
                            href={search()}
                            aria-label={t('nav.search')}
                            className="hidden rounded-full p-2 text-kita-navy-600 hover:bg-kita-navy-50 sm:block"
                        >
                            <Search className="size-4" />
                        </Link>

                        {auth?.user ? (
                            <Link
                                href={dashboard()}
                                className="rounded-full bg-kita-green-500 px-5 py-2 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                            >
                                {t('nav.dashboard')}
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="hidden rounded-full border border-kita-navy-200 px-5 py-2 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500 sm:block"
                                >
                                    {t('nav.login')}
                                </Link>
                                <Link
                                    href={register()}
                                    className="rounded-full bg-kita-green-500 px-5 py-2 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                                >
                                    {t('nav.register')}
                                </Link>
                            </>
                        )}

                        <button
                            type="button"
                            onClick={() => setMenuOpen((open) => !open)}
                            className="rounded-full p-2 text-kita-navy-800 lg:hidden"
                            aria-label={
                                menuOpen
                                    ? t('nav.close_menu')
                                    : t('nav.open_menu')
                            }
                            aria-expanded={menuOpen}
                        >
                            {menuOpen ? (
                                <X className="size-5" />
                            ) : (
                                <Menu className="size-5" />
                            )}
                        </button>
                    </div>
                </div>

                {menuOpen && (
                    <nav className="border-t border-kita-navy-100 lg:hidden">
                        <div className="mx-auto flex max-w-6xl flex-col px-4 py-2">
                            {NAV_ITEMS.map((item) => (
                                <Link
                                    key={item.key}
                                    href={item.href()}
                                    onClick={() => setMenuOpen(false)}
                                    className="py-2.5 text-sm font-medium text-kita-navy-700 hover:text-kita-green-600"
                                >
                                    {t(item.key)}
                                </Link>
                            ))}
                            <Link
                                href={corporateIndex()}
                                onClick={() => setMenuOpen(false)}
                                className="py-2.5 text-sm font-bold text-kita-green-600"
                            >
                                {t('nav.corporate')}
                            </Link>

                            {/* Bilah informasi di atas disembunyikan di
                                ponsel, jadi pengalih bahasanya diulang di
                                sini — tanpa ini pengunjung ponsel tidak
                                punya cara mengganti bahasa sama sekali. */}
                            <LanguageSwitcher className="mt-2 border-t border-kita-navy-100 pt-3 text-kita-navy-700" />
                        </div>
                    </nav>
                )}
            </header>

            <main className="flex-1">{children}</main>

            <footer className="bg-kita-navy-900 text-kita-navy-100">
                <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-4">
                    <div>
                        <img
                            src="/images/logo-kita-light.png"
                            alt={
                                company?.legalName ??
                                'Kompetensi Indonesia Training Academy'
                            }
                            width={640}
                            height={144}
                            loading="lazy"
                            className="h-11 w-auto"
                        />
                        <p className="mt-4 text-sm leading-relaxed">
                            {company?.operationalStatus}
                        </p>
                        <p className="mt-4 text-xs leading-relaxed text-kita-navy-200">
                            {company?.address}
                        </p>
                    </div>

                    {FOOTER_LINKS.map((group) => (
                        <div key={group.key}>
                            <p className="text-sm font-bold text-white">
                                {t(group.key)}
                            </p>
                            <ul className="mt-4 space-y-2.5 text-sm">
                                {group.items.map((item) => (
                                    <li key={item.key}>
                                        <Link
                                            href={item.href()}
                                            className="hover:text-kita-green-500"
                                        >
                                            {t(item.key)}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}

                    <div>
                        <p className="text-sm font-bold text-white">
                            {t('footer.contact_us')}
                        </p>
                        <p className="mt-4 text-sm">
                            {t('footer.contact_blurb')}
                        </p>

                        <a
                            href={`https://wa.me/${whatsapp}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-4 flex items-center justify-between gap-2 rounded-full bg-white/10 py-1.5 pr-1.5 pl-4 text-sm"
                        >
                            <span className="truncate">
                                {t('footer.whatsapp')}
                            </span>
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-kita-green-500 text-kita-navy-950">
                                <Send className="size-4" aria-hidden />
                            </span>
                        </a>

                        <dl className="mt-6 space-y-1.5 text-xs text-kita-navy-200">
                            <div>
                                <dt className="inline">NIB: </dt>
                                <dd className="inline">{company?.nib}</dd>
                            </div>
                            <div>
                                <dt className="inline">SK AHU: </dt>
                                <dd className="inline">{company?.ahuNumber}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div className="border-t border-white/10">
                    <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-xs text-kita-navy-200 sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            &copy; {new Date().getFullYear()}{' '}
                            {company?.legalName}. {t('footer.rights')}
                        </p>
                        <div className="flex flex-wrap gap-4">
                            <Link
                                href="/kebijakan-privasi"
                                className="hover:text-kita-green-500"
                            >
                                {t('footer.privacy')}
                            </Link>
                            <Link
                                href="/syarat-ketentuan"
                                className="hover:text-kita-green-500"
                            >
                                {t('footer.terms')}
                            </Link>
                            <a
                                href="https://jowtech.my.id"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="hover:text-kita-green-500"
                            >
                                {t('footer.developed_by')}
                            </a>
                        </div>
                    </div>
                </div>
            </footer>

            {whatsapp && (
                <a
                    href={`https://wa.me/${whatsapp}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="fixed right-5 bottom-5 z-50 flex size-14 items-center justify-center rounded-full bg-kita-green-500 text-kita-navy-950 shadow-lg transition-transform hover:scale-105"
                    aria-label={t('footer.whatsapp_aria')}
                >
                    <MessageCircle className="size-6" />
                </a>
            )}
        </div>
    );
}
