import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
// Diimpor agar nama berkasnya ikut berubah ketika isinya berubah;
// alasan lengkapnya ada di layouts/public-layout.tsx.
import logoTerang from '../../../images/logo-kita-light.png';
import { LanguageSwitcher } from '@/components/public/language-switcher';
import { useTranslation } from '@/lib/i18n';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

const POIN = ['auth.brand_point_1', 'auth.brand_point_2', 'auth.brand_point_3'];

/**
 * Kerangka halaman autentikasi.
 *
 * Dua kolom: panel merek di kiri, formulir di kanan. Panel merek bukan
 * hiasan — halaman masuk dan daftar adalah satu-satunya halaman yang
 * dilihat calon peserta di antara beranda dan dasbornya, dan sebelum ini
 * halaman itu tidak memuat satu pun tanda bahwa ia masih berada di situs
 * KITA.
 *
 * Di bawah lg panelnya menyusut menjadi bilah navy berisi logo saja:
 * di layar ponsel, tiga butir keunggulan hanya mendorong formulirnya ke
 * bawah lipatan.
 */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { t } = useTranslation();

    return (
        <div className="min-h-svh lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            {/* ------------------------------------------------ PANEL MEREK */}
            <aside className="relative overflow-hidden bg-kita-navy-950 px-6 py-6 lg:flex lg:flex-col lg:justify-between lg:px-12 lg:py-14">
                <span
                    aria-hidden
                    className="absolute -top-28 -right-24 hidden size-80 rounded-full bg-kita-green-500/15 lg:block"
                />
                <span
                    aria-hidden
                    className="absolute -bottom-32 -left-16 hidden size-72 rounded-full bg-white/5 lg:block"
                />

                <Link href={home()} className="relative inline-block">
                    <img
                        src={logoTerang}
                        alt="KITA"
                        width={640}
                        height={144}
                        className="h-9 w-auto lg:h-11"
                    />
                </Link>

                <div className="relative hidden lg:block">
                    <p className="text-sm font-semibold tracking-wide text-kita-green-500 uppercase">
                        {t('auth.brand_tagline')}
                    </p>

                    <ul className="mt-6 space-y-3.5">
                        {POIN.map((kunci) => (
                            <li key={kunci} className="flex gap-3">
                                <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-kita-green-500">
                                    <Check
                                        className="size-3 text-kita-navy-950"
                                        aria-hidden
                                    />
                                </span>
                                <span className="text-sm leading-relaxed text-kita-navy-100">
                                    {t(kunci)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>

                <Link
                    href={home()}
                    className="relative hidden text-xs text-kita-navy-200 transition-colors hover:text-white lg:block"
                >
                    {t('auth.back_to_site')}
                </Link>
            </aside>

            {/* --------------------------------------------------- FORMULIR */}
            <main className="flex flex-col justify-center bg-white px-6 py-10 lg:px-16">
                <div className="mx-auto w-full max-w-sm">
                    <h1 className="text-2xl font-extrabold tracking-tight text-kita-navy-900">
                        {title}
                    </h1>
                    <p className="mt-2 text-sm text-kita-navy-500">
                        {description}
                    </p>

                    <div className="mt-8">{children}</div>

                    <div className="mt-10 flex items-center justify-between gap-4 border-t border-kita-navy-100 pt-5">
                        <Link
                            href={home()}
                            className="text-xs text-kita-navy-500 transition-colors hover:text-kita-navy-900 lg:invisible"
                        >
                            {t('auth.back_to_site')}
                        </Link>

                        <LanguageSwitcher className="text-kita-navy-700" />
                    </div>
                </div>
            </main>
        </div>
    );
}
