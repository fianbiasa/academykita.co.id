import { Link, usePage } from '@inertiajs/react';
/*
 * Logo diimpor, bukan ditulis sebagai alamat "/images/…".
 *
 * Alamat tetap membuat berkas baru memakai nama lama, dan nama lama itu
 * sudah tersimpan di tembolok Cloudflare selama empat jam serta di
 * peramban setiap pengunjung. Logo yang diganti lalu tidak berubah di
 * layar siapa pun, tanpa ada yang keliru di sisi penyebaran. Vite
 * menyisipkan ringkasan isi ke dalam nama berkasnya, sehingga isi yang
 * berbeda selalu beralamat berbeda dan tembolok tidak pernah menyimpan
 * jawaban yang usang.
 */
import logoGelap from '../../images/logo-kita.png';
import logoTerang from '../../images/logo-kita-light.png';
import {
    ChevronDown,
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
import { dashboard, home, search } from '@/routes';
import { index as corporateIndex } from '@/routes/corporate';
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
/**
 * Satu tautan menu, sudah jadi: labelnya diterjemahkan server menurut
 * bahasa yang aktif, dan alamatnya sudah diselesaikan dari nama route,
 * halaman statis, atau alamat bebas yang diketik staf.
 */
interface MenuLeaf {
    id: number;
    label: string;
    href: string;
}

/**
 * Tautan tingkat atas, mungkin menaungi submenu.
 *
 * `href` boleh null, dan hanya pada satu keadaan: tautan yang tujuannya
 * sudah tidak dapat dibuka tetapi masih menaungi submenu yang sehat.
 * Server menahannya sebagai kepala kelompok alih-alih membuangnya,
 * sebab membuangnya berarti menyembunyikan seluruh isi submenunya
 * sekaligus. Yang tidak punya tujuan DAN tidak punya isi sudah dibuang
 * di server dan tidak pernah sampai ke sini.
 */
interface MenuItem extends Omit<MenuLeaf, 'href'> {
    href: string | null;
    children: MenuLeaf[];
}

interface SiteMenu {
    primary: MenuItem[];
    footerQuick: MenuItem[];
    footerInfo: MenuItem[];
}

/*
 * Judul kolom footer tetap di kode, bukan di basis data. Keduanya
 * heading, bukan tautan — tidak ada yang perlu diatur staf di sana, dan
 * memindahkannya hanya menambah dua baris yang dapat dikosongkan tanpa
 * sengaja sehingga kolomnya kehilangan kepala.
 */
const FOOTER_COLUMNS = [
    { key: 'footer.quick_links', items: (menu: SiteMenu) => menu.footerQuick },
    { key: 'footer.information', items: (menu: SiteMenu) => menu.footerInfo },
] as const;

const GAYA_TAUTAN_UTAMA =
    'text-sm font-medium text-kita-navy-700 transition-colors hover:text-kita-green-600';

/**
 * Satu entri menu kepala halaman: tautan biasa, atau kelompok bersubmenu.
 *
 * Panelnya dibuka murni dengan CSS — `group-hover` untuk tetikus,
 * `group-focus-within` untuk papan ketik. Padding atas panel itulah yang
 * menjembatani jaraknya ke pemicu; tanpa padding, panel menutup di
 * tengah perjalanan kursor dan isinya praktis tidak dapat diklik.
 *
 * Kelompok yang induknya kehilangan tujuan dipicu oleh <button>, bukan
 * <span> ber-tabIndex: span yang dibuat dapat difokus tidak mengumumkan
 * apa pun kepada pembaca layar, sehingga pengguna papan ketik mendarat
 * di sesuatu yang tampak tidak melakukan apa-apa.
 */
function EntriMenu({ item }: { item: MenuItem }) {
    if (item.children.length === 0) {
        return item.href === null ? null : (
            <Link href={item.href} prefetch className={GAYA_TAUTAN_UTAMA}>
                {item.label}
            </Link>
        );
    }

    const isiPemicu = (
        <>
            {item.label}
            <ChevronDown
                className="size-3.5 transition-transform group-focus-within:rotate-180 group-hover:rotate-180"
                aria-hidden
            />
        </>
    );

    return (
        <div className="group relative">
            {item.href === null ? (
                <button
                    type="button"
                    aria-haspopup="true"
                    className={`flex cursor-default items-center gap-1 ${GAYA_TAUTAN_UTAMA}`}
                >
                    {isiPemicu}
                </button>
            ) : (
                <Link
                    href={item.href}
                    prefetch
                    aria-haspopup="true"
                    className={`flex items-center gap-1 ${GAYA_TAUTAN_UTAMA}`}
                >
                    {isiPemicu}
                </Link>
            )}

            <div className="invisible absolute top-full left-1/2 z-50 -translate-x-1/2 pt-3 opacity-0 transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                <ul className="min-w-52 rounded-xl border border-kita-navy-100 bg-white py-2 shadow-lg">
                    {item.children.map((anak) => (
                        <li key={anak.id}>
                            <Link
                                href={anak.href}
                                prefetch
                                className="block px-4 py-2 text-sm whitespace-nowrap text-kita-navy-700 transition-colors hover:bg-kita-navy-50 hover:text-kita-green-600"
                            >
                                {anak.label}
                            </Link>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}

/**
 * Entri yang sama untuk panel ponsel.
 *
 * Submenunya dibentangkan, bukan dilipat. Panel ponsel memang sudah
 * menggulung, dan melipat berarti menambah satu ketukan untuk setiap
 * kelompok — biaya yang ditanggung pengunjung demi menghemat ruang yang
 * tidak sedang diperebutkan.
 */
function EntriMenuPonsel({
    item,
    onPilih,
}: {
    item: MenuItem;
    onPilih: () => void;
}) {
    return (
        <>
            {item.href === null ? (
                <p className="pt-2.5 text-sm font-semibold text-kita-navy-900">
                    {item.label}
                </p>
            ) : (
                <Link
                    href={item.href}
                    onClick={onPilih}
                    className="py-2.5 text-sm font-medium text-kita-navy-700 hover:text-kita-green-600"
                >
                    {item.label}
                </Link>
            )}

            {item.children.length > 0 && (
                <div className="flex flex-col border-l border-kita-navy-100 pl-3">
                    {item.children.map((anak) => (
                        <Link
                            key={anak.id}
                            href={anak.href}
                            onClick={onPilih}
                            className="py-2 text-sm text-kita-navy-600 hover:text-kita-green-600"
                        >
                            {anak.label}
                        </Link>
                    ))}
                </div>
            )}
        </>
    );
}

export default function PublicLayout({ children }: PropsWithChildren) {
    const { company, auth, menu } = usePage<{
        company: CompanyInfo;
        auth: Auth;
        menu: SiteMenu;
    }>().props;

    const menuUtama = menu?.primary ?? [];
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
                            src={logoGelap}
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
                        {menuUtama.map((item) => (
                            <EntriMenu key={item.id} item={item} />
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
                            {menuUtama.map((item) => (
                                <EntriMenuPonsel
                                    key={item.id}
                                    item={item}
                                    onPilih={() => setMenuOpen(false)}
                                />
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
                            src={logoTerang}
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

                    {FOOTER_COLUMNS.map((group) => (
                        <div key={group.key}>
                            <p className="text-sm font-bold text-white">
                                {t(group.key)}
                            </p>
                            <ul className="mt-4 space-y-2.5 text-sm">
                                {/* Kaki halaman digambar rata, tanpa tingkat
                                    kedua — MenuLocation::supportsNesting()
                                    sudah menolak submenu di sini, sehingga
                                    `href` null tidak akan pernah muncul. */}
                                {(menu ? group.items(menu) : []).map((item) =>
                                    item.href === null ? null : (
                                        <li key={item.id}>
                                            <Link
                                                href={item.href}
                                                className="hover:text-kita-green-500"
                                            >
                                                {item.label}
                                            </Link>
                                        </li>
                                    ),
                                )}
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
