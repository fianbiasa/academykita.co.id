import { Link } from '@inertiajs/react';
import { IkonLucide } from '@/components/public/ikon-lucide';

export type CategoryTint = 'mint' | 'lemon' | 'rose' | 'sky' | 'lilac' | 'sand';

const TINTS: Record<CategoryTint, { bg: string; icon: string }> = {
    mint: { bg: 'bg-tint-mint', icon: 'text-emerald-600' },
    lemon: { bg: 'bg-tint-lemon', icon: 'text-kita-green-700' },
    rose: { bg: 'bg-tint-rose', icon: 'text-rose-500' },
    sky: { bg: 'bg-tint-sky', icon: 'text-sky-600' },
    lilac: { bg: 'bg-tint-lilac', icon: 'text-violet-600' },
    sand: { bg: 'bg-tint-sand', icon: 'text-amber-600' },
};

/**
 * Kartu kategori: kotak bertint lembut, ikon berwarna, label dua baris.
 */
export function CategoryCard({
    iconName,
    title,
    caption,
    href,
    tint,
}: {
    /** Nama ikon Lucide gaya kebab, dari kolom `icon` bidang pelatihan. */
    iconName: string | null;
    title: string;
    caption?: string;
    href: string;
    tint: CategoryTint;
}) {
    const style = TINTS[tint];

    return (
        <Link
            href={href}
            className={`${style.bg} flex flex-col items-center gap-3 rounded-2xl px-4 py-7 text-center transition-transform hover:-translate-y-1`}
        >
            <IkonLucide nama={iconName} className={`size-8 ${style.icon}`} />
            <span className="text-sm leading-tight font-bold text-kita-navy-900">
                {title}
            </span>
            {caption && (
                <span className="text-xs text-kita-navy-500">{caption}</span>
            )}
        </Link>
    );
}
