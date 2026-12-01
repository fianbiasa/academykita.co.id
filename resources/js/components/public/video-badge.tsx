import { useTranslation } from '@/lib/i18n';

/**
 * Penanda bahwa yang menunggu di balik judul adalah tontonan, bukan
 * bacaan.
 *
 * Memakai teks, bukan hanya ikon: lapisan putar di atas sampul tidak
 * terbaca pembaca layar, dan artikel tanpa sampul tidak punya tempat
 * untuk memasangnya sama sekali.
 */
export function VideoBadge({ className = '' }: { className?: string }) {
    const { t } = useTranslation();

    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full bg-kita-navy-900 px-2.5 py-1 text-[11px] font-semibold text-white ${className}`}
        >
            <PlayGlyph className="size-3" />
            {t('blog.video_badge')}
        </span>
    );
}

/**
 * Lapisan putar di atas sampul. Dekorasi murni — lencananya sudah
 * menyebut "Video" dengan huruf, jadi glif ini disembunyikan dari
 * pembaca layar ketimbang mengulanginya.
 */
export function PlayOverlay() {
    return (
        <span className="absolute inset-0 flex items-center justify-center rounded-xl bg-kita-navy-900/35">
            <PlayGlyph className="size-12 text-white drop-shadow" />
        </span>
    );
}

function PlayGlyph({ className }: { className: string }) {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            className={className}
            fill="currentColor"
        >
            <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm-1.2 6.3 5 3.2a.6.6 0 0 1 0 1l-5 3.2a.6.6 0 0 1-.9-.5V8.8a.6.6 0 0 1 .9-.5Z" />
        </svg>
    );
}
