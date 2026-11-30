import { mediaUrl } from '@/lib/media';

interface MediaImageProps {
    path: string | null | undefined;
    alt: string;
    width: number;
    height: number;
    className?: string;
    /** Gambar di atas lipatan halaman dimuat segera, sisanya ditunda. */
    priority?: boolean;
    fallback?: string;
}

/**
 * Gambar dari disk penyimpanan publik.
 *
 * Selalu menyertakan width/height agar peramban dapat memesan ruangnya lebih
 * dulu — tanpa itu teks di sekitarnya melompat saat gambar selesai dimuat
 * (Cumulative Layout Shift). Lazy loading dimatikan untuk gambar prioritas,
 * karena menunda gambar hero justru memperlambat Largest Contentful Paint.
 */
export function MediaImage({
    path,
    alt,
    width,
    height,
    className,
    priority = false,
    fallback,
}: MediaImageProps) {
    if (!path) {
        return fallback === undefined ? null : (
            <div
                aria-hidden
                className={`flex items-center justify-center bg-kita-navy-50 text-xs text-kita-navy-300 ${className ?? ''}`}
                style={{ aspectRatio: `${width} / ${height}` }}
            >
                {fallback}
            </div>
        );
    }

    return (
        <img
            src={mediaUrl(path) ?? ''}
            alt={alt}
            width={width}
            height={height}
            loading={priority ? 'eager' : 'lazy'}
            decoding={priority ? 'sync' : 'async'}
            fetchPriority={priority ? 'high' : 'auto'}
            className={className}
        />
    );
}
