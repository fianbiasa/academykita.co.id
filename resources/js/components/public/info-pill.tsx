import { type LucideIcon } from 'lucide-react';

interface InfoPillProps {
    icon: LucideIcon;
    label: string;
    value: string;
    caption?: string;
    /** Varian terang untuk dipakai di atas latar navy. */
    tone?: 'dark' | 'light';
}

/**
 * Pil informasi: lencana ikon bundar di kiri, label dan nilai di kanan.
 *
 * Ini elemen khas arah desain yang dipilih. Nilai penting — harga, tanggal,
 * nomor kontak — selalu ditulis dengan warna emas agar menjadi hal pertama
 * yang dibaca mata.
 */
export function InfoPill({
    icon: Icon,
    label,
    value,
    caption,
    tone = 'dark',
}: InfoPillProps) {
    const dark = tone === 'dark';

    return (
        <div className="flex items-stretch gap-0">
            <div
                className={
                    dark
                        ? 'z-10 flex size-14 shrink-0 items-center justify-center rounded-full bg-kita-navy-700 text-white ring-4 ring-white'
                        : 'z-10 flex size-14 shrink-0 items-center justify-center rounded-full bg-white text-kita-navy-700 ring-4 ring-kita-navy-900'
                }
            >
                <Icon className="size-6" aria-hidden />
            </div>

            <div
                className={
                    dark
                        ? '-ml-7 flex min-w-0 flex-1 flex-col justify-center rounded-l-2xl rounded-r-full bg-kita-navy-700 py-2.5 pr-6 pl-10 text-white'
                        : '-ml-7 flex min-w-0 flex-1 flex-col justify-center rounded-l-2xl rounded-r-full bg-white/10 py-2.5 pr-6 pl-10 text-white'
                }
            >
                <p className="text-[11px] font-semibold tracking-wide uppercase opacity-90">
                    {label}
                </p>
                <p className="truncate text-lg leading-tight font-bold text-kita-green-500">
                    {value}
                </p>
                {caption && <p className="text-[11px] opacity-80">{caption}</p>}
            </div>
        </div>
    );
}

interface FeatureMarkProps {
    icon: LucideIcon;
    title: string;
    subtitle?: string;
}

/**
 * Penanda keunggulan: ikon bundar bergaris, teks dua baris.
 * Dipakai sebagai strip di bawah bagian utama.
 */
export function FeatureMark({ icon: Icon, title, subtitle }: FeatureMarkProps) {
    return (
        <div className="flex items-center gap-3">
            <span className="flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-kita-navy-700 text-kita-navy-700">
                <Icon className="size-5" aria-hidden />
            </span>
            <div>
                <p className="text-sm leading-tight font-semibold text-kita-navy-900">
                    {title}
                </p>
                {subtitle && (
                    <p className="text-sm leading-tight text-kita-navy-900">
                        {subtitle}
                    </p>
                )}
            </div>
        </div>
    );
}

/**
 * Judul display: kapital, sangat tebal, jarak huruf rapat.
 */
export function DisplayHeading({
    children,
    className = '',
}: {
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <h1
            className={`text-4xl leading-[0.95] font-extrabold tracking-tight uppercase md:text-6xl ${className}`}
        >
            {children}
        </h1>
    );
}
